<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Employee\DTOs\EmployeeData;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\CancelLeaveRequestData;
use Modules\Leave\DTOs\ChangeBackupData;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestDecisionData;
use Modules\Leave\Enums\BackupStatus;
use Modules\Leave\Enums\RequestStatus;
use Throwable;
use UnexpectedValueException;

final class LeaveRequestDetail extends Component
{
    public string $requestId = '';

    public bool $notFound = false;

    public ?string $formError = null;

    public ?string $successMessage = null;

    /** @var array<string, mixed> */
    public array $request = [];

    /** @var list<array<string, mixed>> */
    public array $decisions = [];

    public string $approverName = '';

    public bool $canCancel = false;

    public bool $canChangeBackup = false;

    public bool $backupModalOpen = false;

    public bool $requiresOnBehalfNote = false;

    public string $cancelReason = '';

    public string $confirmationNote = '';

    public ?string $backupSelection = null;

    public string $handoverNote = '';

    public function mount(string $leaveRequest): void
    {
        $this->requestId = $leaveRequest;

        $userId = Auth::id();

        abort_if($userId === null, 403, 'Anda belum login.');

        $requests = app(LeaveRequestContract::class);
        $role = $this->actorRole();

        $data = $requests->findForActor((int) $leaveRequest, (int) $userId, $role);

        if ($data === null) {
            $this->notFound = true;

            return;
        }

        $this->request = $this->toRequestArray($data);
        $this->loadRelated($requests, (int) $userId, $role);
        $this->successMessage = session()->pull('leave_request_success');
    }

    public function cancel(): void
    {
        $this->formError = null;
        $this->successMessage = null;

        if ($this->request === []) {
            return;
        }

        $userId = Auth::id();

        abort_if($userId === null, 403, 'Anda belum login.');

        $requests = app(LeaveRequestContract::class);
        $role = $this->actorRole();
        $requestId = (int) $this->request['id'];
        $eligibility = $requests->decisionEligibility($requestId, (int) $userId, $role);

        if (! $eligibility->canCancel) {
            $this->formError = 'Pengajuan ini tidak dapat dibatalkan.';

            return;
        }

        $this->validate($this->cancelRules());

        try {
            $requests->cancel(new CancelLeaveRequestData(
                requestId: $requestId,
                actorUserId: (int) $userId,
                actorRole: $role,
                reason: trim($this->cancelReason),
                confirmationNote: $this->requiresOnBehalfNote
                    ? trim($this->confirmationNote)
                    : null,
            ));

            $updated = $requests->findForActor($requestId, (int) $userId, $role);

            if ($updated !== null) {
                $this->request = $this->toRequestArray($updated);
            }

            $this->reset('cancelReason', 'confirmationNote');
            $this->loadRelated($requests, (int) $userId, $role);
            $this->successMessage = 'Pengajuan #'.$requestId.' berhasil dibatalkan.';
        } catch (InvalidArgumentException|UnexpectedValueException $exception) {
            $this->formError = $exception->getMessage();
        } catch (Throwable $exception) {
            report($exception);
            $this->formError = 'Pembatalan gagal diproses karena gangguan sistem. Coba lagi.';
        }
    }

    public function openBackupModal(): void
    {
        $this->formError = null;
        $userId = Auth::id();

        abort_if($userId === null, 403, 'Anda belum login.');

        $requests = app(LeaveRequestContract::class);
        $data = $requests->findForActor((int) $this->requestId, (int) $userId, $this->actorRole());

        if ($data === null || ! $this->ownerCanChangeBackup($data, (int) $userId)) {
            $this->canChangeBackup = false;
            $this->formError = 'Pengganti tidak dapat diubah pada pengajuan ini.';

            return;
        }

        $this->canChangeBackup = true;
        $this->backupSelection = $data->backupIsApprover
            ? 'approver'
            : ($data->backupEmployeeId !== null ? (string) $data->backupEmployeeId : null);
        $this->handoverNote = $data->handoverNote ?? '';
        $this->backupModalOpen = true;
    }

    public function closeBackupModal(): void
    {
        $this->backupModalOpen = false;
        $this->resetErrorBag();
    }

    public function saveBackup(): void
    {
        $this->formError = null;
        $this->resetErrorBag();

        $userId = Auth::id();

        abort_if($userId === null, 403, 'Anda belum login.');

        $requests = app(LeaveRequestContract::class);
        $role = $this->actorRole();
        $request = $requests->findForActor((int) $this->requestId, (int) $userId, $role);

        if ($request === null || ! $this->ownerCanChangeBackup($request, (int) $userId)) {
            $this->canChangeBackup = false;
            $this->formError = 'Pengganti tidak dapat diubah pada pengajuan ini.';

            return;
        }

        $eligibleBackups = app(EmployeeContract::class)->eligibleBackupsFor($request->employeeId);
        $backupOptions = $eligibleBackups === []
            ? ['approver']
            : array_map(static fn (EmployeeData $employee): string => (string) $employee->id, $eligibleBackups);

        $this->validate([
            'backupSelection' => ['required', 'string', Rule::in($backupOptions)],
            'handoverNote' => ['nullable', 'string', 'max:500'],
        ], [
            'backupSelection.required' => 'Pilih pengganti atau pilih Dikover atasan langsung.',
            'backupSelection.in' => 'Pilihan pengganti tidak tersedia. Silakan pilih ulang.',
            'handoverNote.max' => 'Catatan serah terima maksimal 500 karakter.',
        ]);

        $backupIsApprover = $this->backupSelection === 'approver';
        $backupEmployeeId = ! $backupIsApprover && ctype_digit((string) $this->backupSelection)
            ? (int) $this->backupSelection
            : null;

        try {
            $requests->changeBackup(new ChangeBackupData(
                requestId: $request->id,
                actorUserId: (int) $userId,
                backupEmployeeId: $backupEmployeeId,
                backupIsApprover: $backupIsApprover,
                handoverNote: trim($this->handoverNote) !== '' ? trim($this->handoverNote) : null,
                confirmationNote: null,
            ));

            $updated = $requests->findForActor($request->id, (int) $userId, $role);

            if ($updated !== null) {
                $this->request = $this->toRequestArray($updated);
            }

            $this->loadRelated($requests, (int) $userId, $role);
            $this->backupModalOpen = false;
            $this->reset('backupSelection', 'handoverNote');
            $this->successMessage = 'Pengganti berhasil diperbarui.';
        } catch (InvalidArgumentException|UnexpectedValueException $exception) {
            $this->formError = $exception->getMessage();
        } catch (Throwable $exception) {
            report($exception);
            $this->formError = 'Pengganti gagal diperbarui karena gangguan sistem. Coba lagi.';
        }
    }

    public function render()
    {
        return view('livewire.leave-request-detail');
    }

    private function loadRelated(LeaveRequestContract $requests, int $userId, UserRole $role): void
    {
        if ($this->request === []) {
            return;
        }

        $requestId = (int) $this->request['id'];

        $this->decisions = array_map(
            fn (LeaveRequestDecisionData $decision): array => $this->toDecisionArray($decision),
            $requests->decisionsFor($requestId),
        );

        $eligibility = $requests->decisionEligibility($requestId, $userId, $role);
        $this->canCancel = $eligibility->canCancel;
        $this->requiresOnBehalfNote = $eligibility->requiresOnBehalfNote;
        $this->approverName = $this->resolveApproverName();

        $data = $requests->findForActor($requestId, $userId, $role);
        $this->canChangeBackup = $data !== null && $this->ownerCanChangeBackup($data, $userId);
    }

    /**
     * @return list<EmployeeData>
     */
    #[Computed]
    public function eligibleBackups(): array
    {
        if (! $this->canChangeBackup || $this->request === []) {
            return [];
        }

        return app(EmployeeContract::class)->eligibleBackupsFor((int) $this->request['employeeId']);
    }

    private function ownerCanChangeBackup(LeaveRequestData $request, int $userId): bool
    {
        $employee = app(EmployeeContract::class)->findByUserId($userId);

        if ($employee === null || $employee->id !== $request->employeeId) {
            return false;
        }

        if (in_array($request->status, [RequestStatus::Rejected, RequestStatus::Cancelled], true)) {
            return false;
        }

        return $request->status !== RequestStatus::Approved
            || $request->startDate->toDateString() > CarbonImmutable::today((string) config('app.display_timezone'))->toDateString();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function cancelRules(): array
    {
        $rules = [
            'cancelReason' => ['required', 'string', 'min:3', 'max:1000'],
        ];

        if ($this->requiresOnBehalfNote) {
            $rules['confirmationNote'] = ['required', 'string', 'min:3', 'max:1000'];
        }

        return $rules;
    }

    private function resolveApproverName(): string
    {
        if ($this->request === []) {
            return '';
        }

        $employees = app(EmployeeContract::class);
        $employee = $employees->findById((int) $this->request['employeeId']);

        if ($employee === null || $employee->approverId === null || $employee->approverId === $employee->id) {
            return 'Super Admin';
        }

        $approver = $employees->findById($employee->approverId);

        if ($approver === null) {
            return 'Super Admin';
        }

        return $approver->name;
    }

    /**
     * @return array<string, mixed>
     */
    private function toRequestArray(LeaveRequestData $data): array
    {
        return [
            'id' => $data->id,
            'employeeId' => $data->employeeId,
            'employeeName' => $data->employeeName,
            'leaveTypeName' => $data->leaveTypeName,
            'startDate' => $data->startDate->format('d F Y'),
            'endDate' => $data->endDate->format('d F Y'),
            'daysLabel' => number_format((float) $data->days, 2).' hari',
            'reason' => $data->reason,
            'submittedAt' => $data->submittedAt?->format('d F Y H:i') ?? '-',
            'statusValue' => $data->status->value,
            'statusLabel' => $data->status->getLabel(),
            'attachmentDocumentId' => $data->attachmentDocumentId,
            'backupEmployeeId' => $data->backupEmployeeId,
            'backupName' => $data->backupName,
            'backupStatusValue' => $data->backupStatus,
            'backupStatusLabel' => BackupStatus::tryFrom($data->backupStatus ?? '')?->getLabel(),
            'backupIsApprover' => $data->backupIsApprover,
            'handoverNote' => $data->handoverNote,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toDecisionArray(LeaveRequestDecisionData $decision): array
    {
        return [
            'decidedAt' => $decision->decidedAt
                ->setTimezone((string) config('app.display_timezone'))
                ->format('d M Y H:i'),
            'actionLabel' => $decision->historyLabel(),
            'decisionValue' => $decision->decision->value,
            'actorName' => $decision->actorName ?? $decision->actorRole->label(),
            'onBehalfOfEmployeeName' => $decision->onBehalfOfEmployeeName,
            'reasonLabel' => $decision->decision->value === 'approved' ? 'Catatan Persetujuan' : 'Alasan',
            'reason' => $decision->reason ?? '-',
            'confirmationNote' => $decision->confirmationNote ?? '-',
        ];
    }

    private function actorRole(): UserRole
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return UserRole::Employee;
        }

        $rawRole = $user->getAttribute('role');

        if ($rawRole instanceof UserRole) {
            return $rawRole;
        }

        return is_string($rawRole) ? UserRole::tryFrom($rawRole) ?? UserRole::Employee : UserRole::Employee;
    }
}
