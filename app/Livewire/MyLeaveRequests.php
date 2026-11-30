<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\CancelLeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\Enums\RequestStatus;

final class MyLeaveRequests extends Component
{
    public ?int $employeeId = null;

    public string $employeeName = '';

    public ?string $formError = null;

    public ?string $successMessage = null;

    public function mount(EmployeeContract $employees): void
    {
        $userId = Auth::id();

        abort_if($userId === null, 403, 'Anda belum login.');

        $employee = $employees->findByUserId((int) $userId);

        abort_unless($employee !== null && $employee->isActive, 403, 'Profil karyawan aktif tidak ditemukan.');

        $this->employeeId = $employee->id;
        $this->employeeName = $employee->name;
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function requests(): array
    {
        if ($this->employeeId === null) {
            return [];
        }

        $models = app(LeaveRequestContract::class)->forEmployee($this->employeeId);

        $requests = [];

        foreach ($models as $data) {
            $requests[] = $this->toRequestRow($data);
        }

        return $requests;
    }

    /**
     * @return array<string, mixed>
     */
    private function toRequestRow(LeaveRequestData $data): array
    {
        return [
            'id' => $data->id,
            'employeeName' => $data->employeeName ?? $this->employeeName,
            'leaveTypeId' => $data->leaveTypeId,
            'leaveTypeName' => $data->leaveTypeName ?? '',
            'startDate' => $data->startDate->format('Y-m-d'),
            'endDate' => $data->endDate->format('Y-m-d'),
            'daysLabel' => number_format((float) $data->days, 1).' hari',
            'reason' => $data->reason,
            'status' => $data->status,
            'statusValue' => $data->status->value,
            'submittedAt' => $data->submittedAt?->format('d M Y H:i') ?? '',
            'canCancel' => $data->status === RequestStatus::Submitted,
        ];
    }

    public function cancel(int $requestId): void
    {
        $userId = Auth::id();

        abort_if($userId === null, 403, 'Anda belum login.');

        $requests = app(LeaveRequestContract::class);

        $request = $requests->findForActor($requestId, (int) $userId, $this->actorRole());

        abort_if($request === null, 403, 'Pengajuan tidak ditemukan atau tidak dapat diakses.');

        if ($request->status !== RequestStatus::Submitted) {
            $this->formError = 'Hanya pengajuan dengan status diajukan yang dapat dibatalkan.';

            return;
        }

        try {
            $requests->cancel(new CancelLeaveRequestData(
                requestId: $requestId,
                actorUserId: (int) $userId,
                actorRole: $this->actorRole(),
                reason: 'Dibatalkan oleh karyawan.',
                confirmationNote: null,
            ));

            $this->successMessage = 'Pengajuan #'.$requestId.' berhasil dibatalkan.';
        } catch (\Throwable $exception) {
            $this->formError = $exception->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.my-leave-requests');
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
