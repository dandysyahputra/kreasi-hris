<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\CancelLeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\Enums\RequestStatus;
use Throwable;

final class MyLeaveRequests extends Component
{
    use WithPagination;

    public ?int $employeeId = null;

    public string $employeeName = '';

    public string $statusFilter = '';

    public string $yearFilter = '';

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

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedYearFilter(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<array<string, mixed>>
     */
    #[Computed]
    public function requests(): LengthAwarePaginator
    {
        if ($this->employeeId === null) {
            return (new LengthAwarePaginator([], 0, 10))->withQueryString();
        }

        $perPage = 10;
        $page = $this->getPage();

        $rows = collect(app(LeaveRequestContract::class)->forEmployee($this->employeeId))
            ->filter(fn (LeaveRequestData $data): bool => $this->matchesFilters($data))
            ->map(fn (LeaveRequestData $data): array => $this->toRequestRow($data))
            ->values();

        $items = $rows
            ->slice(($page - 1) * $perPage, $perPage)
            ->values()
            ->all();

        return (new LengthAwarePaginator($items, $rows->count(), $perPage, $page))->withQueryString();
    }

    /**
     * @return list<array<string, string>>
     */
    #[Computed]
    public function statusOptions(): array
    {
        $options = [['value' => '', 'label' => 'Semua status']];

        foreach (RequestStatus::cases() as $status) {
            $options[] = ['value' => $status->value, 'label' => $status->getLabel()];
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function yearOptions(): array
    {
        if ($this->employeeId === null) {
            return [];
        }

        $years = [];

        foreach (app(LeaveRequestContract::class)->forEmployee($this->employeeId) as $data) {
            $year = (string) $data->submittedAt->year;
            $years[$year] = $year;
        }

        $options = array_values($years);
        rsort($options);

        return $options;
    }

    public function cancel(int $requestId): void
    {
        $userId = Auth::id();

        abort_if($userId === null, 403, 'Anda belum login.');

        $requests = app(LeaveRequestContract::class);
        $role = $this->actorRole();

        $request = $requests->findForActor($requestId, (int) $userId, $role);

        abort_if($request === null, 403, 'Pengajuan tidak ditemukan atau tidak dapat diakses.');

        if ($request->status !== RequestStatus::Submitted) {
            $this->formError = 'Hanya pengajuan dengan status diajukan yang dapat dibatalkan.';

            return;
        }

        try {
            $requests->cancel(new CancelLeaveRequestData(
                requestId: $requestId,
                actorUserId: (int) $userId,
                actorRole: $role,
                reason: 'Dibatalkan oleh karyawan.',
                confirmationNote: null,
            ));

            unset($this->requests);
            $this->successMessage = 'Pengajuan #'.$requestId.' berhasil dibatalkan.';
        } catch (Throwable $exception) {
            $this->formError = $exception->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.my-leave-requests');
    }

    private function matchesFilters(LeaveRequestData $data): bool
    {
        if ($this->statusFilter !== '' && $data->status->value !== $this->statusFilter) {
            return false;
        }

        if ($this->yearFilter === '') {
            return true;
        }

        $year = (string) $data->submittedAt->year;

        return $year === $this->yearFilter;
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
            'statusLabel' => $data->status->getLabel(),
            'statusValue' => $data->status->value,
            'submittedAt' => $data->submittedAt?->format('d M Y H:i') ?? '',
            'canCancel' => $data->status === RequestStatus::Submitted,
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
