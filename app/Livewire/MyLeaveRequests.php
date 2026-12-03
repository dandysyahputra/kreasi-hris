<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\DTOs\CancelLeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestDecisionData;
use Modules\Leave\Enums\RequestStatus;
use Throwable;

final class MyLeaveRequests extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $employeeId = null;

    #[Locked]
    public string $employeeName = '';

    public string $statusFilter = '';

    public string $yearFilter = '';

    public string $searchFilter = '';

    public string $leaveTypeFilter = '';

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

    public function updatedSearchFilter(): void
    {
        $this->resetPage();
    }

    public function updatedLeaveTypeFilter(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<array<string, mixed>>
     */
    #[Computed]
    public function requests(): LengthAwarePaginator
    {
        $perPage = 10;
        $page = $this->getPage();
        $leaveTypeId = ctype_digit($this->leaveTypeFilter)
            ? (int) $this->leaveTypeFilter
            : null;

        $requests = app(LeaveRequestContract::class);
        $pageData = $requests->pageForEmployee(
            employeeId: $this->authenticatedEmployeeId(),
            page: $page,
            perPage: $perPage,
            status: $this->statusFilter !== '' ? $this->statusFilter : null,
            year: $this->yearFilter !== '' ? (int) $this->yearFilter : null,
            leaveTypeId: $leaveTypeId,
            search: $this->searchFilter !== '' ? $this->searchFilter : null,
        );

        $latestDecisions = $requests->latestDecisionsFor(
            array_map(static fn (LeaveRequestData $request): int => $request->id, $pageData->items),
        );

        $items = array_map(
            fn (LeaveRequestData $data): array => $this->toRequestRow($data, $latestDecisions[$data->id] ?? null),
            $pageData->items,
        );

        return (new LengthAwarePaginator(
            $items,
            $pageData->total,
            $pageData->perPage,
            $pageData->currentPage,
            ['path' => request()->url()],
        ))->withQueryString();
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
        $years = [];

        foreach (app(LeaveRequestContract::class)->forEmployee($this->authenticatedEmployeeId()) as $data) {
            if ($data->submittedAt === null) {
                continue;
            }

            $year = (string) $data->submittedAt->year;
            $years[$year] = $year;
        }

        $options = array_values($years);
        rsort($options);

        return $options;
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    #[Computed]
    public function leaveTypeOptions(): array
    {
        return array_map(
            static fn ($leaveType): array => [
                'id' => $leaveType->id,
                'name' => $leaveType->name,
            ],
            app(LeaveTypeContract::class)->activeTypes(),
        );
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
            report($exception);
            $this->formError = 'Pengajuan gagal dibatalkan karena gangguan sistem. Coba lagi.';
        }
    }

    public function render()
    {
        return view('livewire.my-leave-requests');
    }

    /**
     * @return array<string, mixed>
     */
    private function toRequestRow(LeaveRequestData $data, ?LeaveRequestDecisionData $latestDecision = null): array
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
            'isDraft' => $data->status === RequestStatus::Draft,
            'latestDecisionLabel' => $latestDecision?->historyLabel(),
            'latestDecisionActorName' => $latestDecision?->actorName ?? $latestDecision?->actorRole->label(),
            'latestDecisionAt' => $latestDecision?->decidedAt
                ->setTimezone((string) config('app.display_timezone'))
                ->format('d M Y H:i'),
            'latestDecisionReason' => $latestDecision?->reason,
        ];
    }

    private function authenticatedEmployeeId(): int
    {
        $userId = Auth::id();

        abort_if($userId === null, 403, 'Anda belum login.');

        $employee = app(EmployeeContract::class)->findByUserId((int) $userId);

        abort_unless($employee !== null && $employee->isActive, 403, 'Profil karyawan aktif tidak ditemukan.');

        return $employee->id;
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
