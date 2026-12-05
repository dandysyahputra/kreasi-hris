<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Leave\Approval\RequestStatusMachine;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Events\LeaveBackupDesignated;
use Modules\Leave\Events\LeaveRequestSubmitted;
use Modules\Employee\Contracts\EmployeeContract;

final class SubmitLeaveRequestDraft
{
    public function __construct(
        private readonly LeaveRequestRepository $requests,
        private readonly ValidateLeaveRequest $validate,
        private readonly RequestStatusMachine $statusMachine,
        private readonly RecordAuditLog $auditLog,
        private readonly EmployeeContract $employees,
    ) {}

    public function handle(int $draftId, int $actorUserId): LeaveRequestData
    {
        return DB::transaction(function () use ($draftId, $actorUserId): LeaveRequestData {
            $draft = $this->requests->findForUpdate($draftId);

            if ($draft === null) {
                throw new InvalidArgumentException('Draf tidak ditemukan.');
            }

            $requestData = $this->requests->toData($draft);

            if ($requestData->status !== RequestStatus::Draft) {
                throw new InvalidArgumentException('Draf sudah dikirim atau tidak dapat dikirim lagi.');
            }

            $actor = $this->employees->findByUserId($actorUserId);

            if ($actor === null || $actor->id !== $requestData->employeeId) {
                throw new InvalidArgumentException('Draf tidak dapat dikirim oleh pengguna ini.');
            }

            $employeeId = (int) $draft->getAttribute('employee_id');
            $leaveTypeId = (int) $draft->getAttribute('leave_type_id');

            $submitData = new \Modules\Leave\DTOs\SubmitLeaveRequestData(
                employeeId: $employeeId,
                leaveTypeId: $leaveTypeId,
                startDate: $requestData->startDate,
                endDate: $requestData->endDate,
                reason: $requestData->reason,
                attachmentDocumentId: $requestData->attachmentDocumentId,
                actorUserId: $actorUserId,
                arrivalTime: $draft->getAttribute('arrival_time') !== null
                    ? (string) $draft->getAttribute('arrival_time')
                    : null,
                backupEmployeeId: $requestData->backupEmployeeId,
                backupIsApprover: $requestData->backupIsApprover,
                handoverNote: $requestData->handoverNote,
            );

            $preview = $this->validate->handle($submitData);

            if (! $preview->valid) {
                $message = reset($preview->errors);

                throw new InvalidArgumentException($message === false ? 'Draf belum dapat diajukan.' : $message);
            }

            if ($this->requests->hasOverlapExcluding($employeeId, $requestData->startDate, $requestData->endDate, $draftId)) {
                throw new InvalidArgumentException('Pengajuan bertabrakan dengan pengajuan lain.');
            }

            $draft->setAttribute('status', $this->statusMachine->initialStatus());
            $draft->setAttribute('days', $preview->days);
            $draft->setAttribute('submitted_at', CarbonImmutable::now());
            $draft->save();

            $this->auditLog->handle(
                action: 'leave_request.submitted',
                auditable: $draft,
                after: $draft->toArray(),
                actorUserId: $actorUserId,
            );

            $submitted = $this->requests->toData($draft);

            event(new LeaveRequestSubmitted(new LeaveRequestEventData(
                requestId: $submitted->id,
                employeeId: $submitted->employeeId,
                leaveTypeId: $submitted->leaveTypeId,
                status: $submitted->status,
                decisionId: null,
                actorUserId: $actorUserId,
            )));

            if ($submitted->backupEmployeeId !== null || $submitted->backupIsApprover) {
                event(new LeaveBackupDesignated(new LeaveRequestEventData(
                    requestId: $submitted->id,
                    employeeId: $submitted->employeeId,
                    leaveTypeId: $submitted->leaveTypeId,
                    status: $submitted->status,
                    decisionId: null,
                    actorUserId: $actorUserId,
                ), backupEmployeeId: $submitted->backupEmployeeId, backupIsApprover: $submitted->backupIsApprover, handoverNote: $submitted->handoverNote));
            }

            return $submitted;
        });
    }
}
