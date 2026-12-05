<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Leave\Approval\ApprovalContext;
use Modules\Leave\Approval\DecisionCommand;
use Modules\Leave\Approval\RequestStatusMachine;
use Modules\Leave\Approval\ResolveApprovalContext;
use Modules\Leave\DTOs\LeaveBalanceEntryData;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestDecisionData;
use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Leave\Enums\BackupStatus;
use Modules\Leave\Enums\DecisionAction;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Events\LeaveRequestApproved;
use Modules\Leave\Events\LeaveRequestCancelled;
use Modules\Leave\Events\LeaveRequestRejected;
use Modules\Leave\Policies\LeaveRequestPolicy;
use UnexpectedValueException;

final class ApplyLeaveRequestDecision
{
    public function __construct(
        private readonly LeaveRequestRepository $requests,
        private readonly LeaveRequestDecisionRepository $decisions,
        private readonly ResolveApprovalContext $resolveContext,
        private readonly LeaveRequestPolicy $policy,
        private readonly RequestStatusMachine $statusMachine,
        private readonly LeaveTypeRepository $leaveTypes,
        private readonly LeaveBalanceRepository $balances,
        private readonly PostLeaveBalanceEntry $postEntry,
        private readonly RecordAuditLog $auditLog,
    ) {}

    public function handle(DecisionCommand $command): LeaveRequestDecisionData
    {
        $this->assertReason($command);

        return DB::transaction(function () use ($command): LeaveRequestDecisionData {
            $model = $this->requests->findForUpdate($command->requestId);

            if ($model === null) {
                throw new InvalidArgumentException('Pengajuan tidak ditemukan.');
            }

            $request = $this->requests->toData($model);
            $context = $this->resolveContext->handle($request, $command->actorUserId, $command->actorRole);
            $onBehalfOfEmployeeId = $this->authorize($command, $context);

            $from = $request->status;
            $to = $command->decision->targetStatus();

            if (! $this->statusMachine->canTransition($from, $to)) {
                throw new InvalidArgumentException('Pengajuan ini tidak dapat diproses dengan tindakan tersebut. Muat ulang halaman untuk melihat informasi terbaru.');
            }

            if ($command->decision === DecisionAction::Approved) {
                $this->validateBackupAtApproval($request);
                $this->validateApprovalTarget($request);
            }

            $decisionModel = $this->decisions->create([
                'leave_request_id' => $request->id,
                'decision' => $command->decision,
                'actor_user_id' => $command->actorUserId,
                'actor_role' => $command->actorRole,
                'on_behalf_of_employee_id' => $onBehalfOfEmployeeId,
                'confirmation_note' => $this->normalize($command->confirmationNote),
                'reason' => $this->normalize($command->reason),
            ]);

            $decision = $this->decisions->toData($decisionModel);

            $this->requests->updateStatus($model, $to);
            $this->postLedger($command->decision, $request, $from);

            $this->auditLog->handle(
                action: 'leave_request.'.$command->decision->value,
                auditable: $model,
                before: ['status' => $from->value],
                after: [
                    'status' => $to->value,
                    'decision_id' => $decision->id,
                    'history_label' => $decision->historyLabel(),
                    'on_behalf_of_employee_id' => $onBehalfOfEmployeeId,
                ],
                actorUserId: $command->actorUserId,
                reason: $this->normalize($command->confirmationNote) ?? $this->normalize($command->reason),
            );

            event($this->eventFor($request, $command, $decision, $to));

            return $decision;
        });
    }

    private function assertReason(DecisionCommand $command): void
    {
        if ($command->decision === DecisionAction::Approved) {
            if ($command->reason === null || mb_strlen(trim($command->reason)) < 5) {
                throw new InvalidArgumentException('Catatan persetujuan wajib diisi minimal 5 karakter.');
            }

            return;
        }

        if (! in_array($command->decision, [DecisionAction::Rejected, DecisionAction::Cancelled], true)) {
            return;
        }

        if ($command->reason === null || trim($command->reason) === '') {
            throw new InvalidArgumentException('Alasan wajib diisi.');
        }
    }

    private function authorize(DecisionCommand $command, ApprovalContext $context): ?int
    {
        $allowed = match ($command->decision) {
            DecisionAction::Approved, DecisionAction::Rejected => $this->policy->decide($context),
            DecisionAction::Cancelled => $this->policy->cancel($context),
        };

        if (! $allowed) {
            throw new InvalidArgumentException('Anda tidak memiliki izin untuk memproses pengajuan ini.');
        }

        $onBehalfOfEmployeeId = $context->onBehalfOfEmployeeId();

        if ($onBehalfOfEmployeeId !== null && ($command->confirmationNote === null || trim($command->confirmationNote) === '')) {
            throw new InvalidArgumentException('Catatan konfirmasi wajib diisi untuk pengajuan yang diproses atas nama atasan.');
        }

        return $onBehalfOfEmployeeId;
    }

    private function postLedger(DecisionAction $decision, LeaveRequestData $request, RequestStatus $from): void
    {
        $needsUsage = $decision === DecisionAction::Approved;
        $needsReversal = $decision === DecisionAction::Cancelled && $from === RequestStatus::Approved;

        if (! $needsUsage && ! $needsReversal) {
            return;
        }

        $leaveType = $this->leaveTypes->findById($request->leaveTypeId);

        if ($leaveType === null) {
            throw new UnexpectedValueException('Jenis pengajuan tidak ditemukan.');
        }

        if (! $leaveType->deductsBalance) {
            return;
        }

        if ($needsUsage) {
            if ($this->balances->balanceForUpdate($request->employeeId, $request->leaveTypeId) < $request->days) {
                throw new InvalidArgumentException('Saldo cuti tidak mencukupi saat persetujuan.');
            }

            $this->postEntry($request, LeaveBalanceEntryType::Usage, -$request->days, $request->id.':usage');

            return;
        }

        $this->postEntry($request, LeaveBalanceEntryType::Reversal, $request->days, $request->id.':reversal');
    }

    private function postEntry(
        LeaveRequestData $request,
        LeaveBalanceEntryType $entryType,
        float $amountDays,
        string $referenceId,
    ): void {
        $this->postEntry->handle(new LeaveBalanceEntryData(
            employeeId: $request->employeeId,
            leaveTypeId: $request->leaveTypeId,
            entryType: $entryType,
            amountDays: $amountDays,
            effectiveDate: $request->startDate,
            referenceType: 'leave_request',
            referenceId: $referenceId,
        ));
    }

    private function eventFor(
        LeaveRequestData $request,
        DecisionCommand $command,
        LeaveRequestDecisionData $decision,
        RequestStatus $status,
    ): object {
        $data = new LeaveRequestEventData(
            requestId: $request->id,
            employeeId: $request->employeeId,
            leaveTypeId: $request->leaveTypeId,
            status: $status,
            decisionId: $decision->id,
            actorUserId: $command->actorUserId,
        );

        return match ($command->decision) {
            DecisionAction::Approved => new LeaveRequestApproved($data),
            DecisionAction::Rejected => new LeaveRequestRejected($data),
            DecisionAction::Cancelled => new LeaveRequestCancelled($data),
        };
    }

    private function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function validateApprovalTarget(LeaveRequestData $request): void
    {
        $leaveType = $this->leaveTypes->findById($request->leaveTypeId);

        if ($leaveType === null || ! $leaveType->isActive) {
            throw new InvalidArgumentException('Jenis pengajuan tidak aktif.');
        }

        if ($this->requests->hasOverlapExcluding($request->employeeId, $request->startDate, $request->endDate, $request->id)) {
            throw new InvalidArgumentException('Pengajuan bertabrakan dengan pengajuan lain.');
        }
    }

    /**
     * Re-validate B4 at approval time. Block when backup declined or unavailable.
     */
    private function validateBackupAtApproval(LeaveRequestData $request): void
    {
        if ($request->backupStatus === BackupStatus::Declined->value) {
            throw new InvalidArgumentException('Pengganti menolak. Minta pemohon memilih pengganti lain.');
        }

        if ($request->backupEmployeeId === null) {
            return;
        }

        $start = $request->startDate;
        $end = $request->endDate;

        if ($this->requests->hasOverlap($request->backupEmployeeId, $start, $end)) {
            throw new InvalidArgumentException('Pengganti tidak tersedia pada tanggal pengajuan karena memiliki cuti yang tumpang tindih.');
        }

        if ($this->requests->isBackupCommittedForOverlap($request->backupEmployeeId, $start, $end, $request->id)) {
            throw new InvalidArgumentException('Pengganti sudah ditugaskan untuk pengajuan lain pada tanggal yang sama.');
        }
    }
}
