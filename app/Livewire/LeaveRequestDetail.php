<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\CancelLeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestDecisionData;
use Throwable;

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

    public bool $requiresOnBehalfNote = false;

    public string $cancelReason = '';

    public string $confirmationNote = '';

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
        } catch (Throwable $exception) {
            $this->formError = $exception->getMessage();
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
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toDecisionArray(LeaveRequestDecisionData $decision): array
    {
        return [
            'decidedAt' => $decision->decidedAt->format('d M Y H:i'),
            'actionLabel' => $decision->historyLabel(),
            'decisionValue' => $decision->decision->value,
            'actorName' => $decision->actorName,
            'reason' => $decision->reason ?? '-',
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
