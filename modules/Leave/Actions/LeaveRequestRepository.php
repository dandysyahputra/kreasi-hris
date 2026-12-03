<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\DTOs\LeaveRequestCounts;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\Enums\BackupStatus;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;

final class LeaveRequestRepository
{
    public function __construct(
        private readonly EmployeeContract $employees,
        private readonly LeaveTypeContract $leaveTypes,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): LeaveRequest
    {
        return LeaveRequest::query()->create($attributes);
    }

    public function find(int $id): ?LeaveRequest
    {
        return LeaveRequest::query()->find($id);
    }

    public function findByDocumentId(int $documentId): ?LeaveRequest
    {
        return LeaveRequest::query()
            ->where('attachment_document_id', $documentId)
            ->first();
    }

    public function findForUpdate(int $id): ?LeaveRequest
    {
        return LeaveRequest::query()->whereKey($id)->lockForUpdate()->first();
    }

    public function findOwnedDraftForUpdate(int $draftId, int $employeeId): ?LeaveRequest
    {
        return LeaveRequest::query()
            ->whereKey($draftId)
            ->where('employee_id', $employeeId)
            ->where('status', RequestStatus::Draft)
            ->lockForUpdate()
            ->first();
    }

    /**
     * @return list<LeaveRequest>
     */
    public function submittedRequests(): array
    {
        return LeaveRequest::query()
            ->where('status', RequestStatus::Submitted)
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->get()
            ->all();
    }

    /**
     * @return list<LeaveRequest>
     */
    public function monthlyRequests(int $year, int $month): array
    {
        $start = CarbonImmutable::create($year, $month, 1)->startOfMonth();
        $end = $start->endOfMonth();

        return LeaveRequest::query()
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->orderBy('start_date')
            ->orderBy('id')
            ->get()
            ->all();
    }

    /**
     * @param  list<int>  $employeeIds
     * @return list<LeaveRequest>
     */
    public function teamRequestsBetween(array $employeeIds, CarbonImmutable $startDate, CarbonImmutable $endDate): array
    {
        if ($employeeIds === []) {
            return [];
        }

        return LeaveRequest::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereIn('status', [RequestStatus::Submitted, RequestStatus::Approved])
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->orderBy('start_date')
            ->orderBy('end_date')
            ->orderBy('id')
            ->get()
            ->all();
    }

    /**
     * @return list<LeaveRequest>
     */
    public function requestsForEmployee(int $employeeId): array
    {
        return LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get()
            ->all();
    }

    /**
     * @return LengthAwarePaginator<LeaveRequest>
     */
    public function paginateForEmployee(
        int $employeeId,
        int $page,
        int $perPage,
        ?string $status,
        ?int $year,
        ?int $leaveTypeId,
        ?string $search,
    ): LengthAwarePaginator {
        $query = LeaveRequest::query()
            ->where('employee_id', $employeeId);

        if ($status !== null) {
            $query->where('status', $status);
        }

        if ($year !== null) {
            $query->whereYear('submitted_at', $year);
        }

        if ($leaveTypeId !== null) {
            $query->where('leave_type_id', $leaveTypeId);
        }

        $search = $search === null ? null : trim($search);

        if ($search !== null && $search !== '') {
            $numericId = ctype_digit(ltrim($search, '#'))
                ? (int) ltrim($search, '#')
                : null;

            $query->where(function ($builder) use ($numericId, $search): void {
                if ($numericId !== null) {
                    $builder->whereKey($numericId);
                }

                $builder->orWhereIn(
                    'leave_type_id',
                    LeaveType::query()
                        ->select('id')
                        ->where('name', 'like', '%'.$search.'%'),
                );
            });
        }

        return $query
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * @return list<LeaveRequest>
     */
    public function submittedRequestsForApprover(int $employeeApproverId): array
    {
        return LeaveRequest::query()
            ->where('status', RequestStatus::Submitted)
            ->whereIn('employee_id', function ($query) use ($employeeApproverId): void {
                $query->select('id')
                    ->from('employees')
                    ->where('approver_id', $employeeApproverId);
            })
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->get()
            ->all();
    }

    public function updateStatus(LeaveRequest $request, RequestStatus $status): void
    {
        $request->setAttribute('status', $status);
        $request->save();
    }

    public function hasOverlap(int $employeeId, CarbonImmutable $startDate, CarbonImmutable $endDate): bool
    {
        return $this->hasOverlapExcluding($employeeId, $startDate, $endDate, null);
    }

    public function hasOverlapExcluding(
        int $employeeId,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        ?int $excludeRequestId,
    ): bool {
        $statuses = array_values(array_filter(
            array_map(static fn (RequestStatus $status): ?string => $status->blocksOverlap() ? $status->value : null, RequestStatus::cases()),
            static fn (?string $status): bool => $status !== null,
        ));

        $query = LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->whereIn('status', $statuses)
            ->where('start_date', '<=', $endDate->endOfDay()->toDateTimeString())
            ->where('end_date', '>=', $startDate->startOfDay()->toDateTimeString());

        if ($excludeRequestId !== null) {
            $query->whereKeyNot($excludeRequestId);
        }

        return $query->exists();
    }

    public function hasHistoryForEmployee(int $employeeId): bool
    {
        return LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->exists()
            || LeaveBalanceEntry::query()
                ->where('employee_id', $employeeId)
                ->exists();
    }

    public function isBackupCommittedForOverlap(int $backupEmployeeId, CarbonImmutable $startDate, CarbonImmutable $endDate, ?int $excludeRequestId = null): bool
    {
        $query = LeaveRequest::query()
            ->where('backup_employee_id', $backupEmployeeId)
            ->whereIn('backup_status', [BackupStatus::Pending->value, BackupStatus::Accepted->value])
            ->where('start_date', '<=', $endDate->endOfDay()->toDateTimeString())
            ->where('end_date', '>=', $startDate->startOfDay()->toDateTimeString());

        if ($excludeRequestId !== null) {
            $query->whereKeyNot($excludeRequestId);
        }

        return $query->exists();
    }

    public function usedDays(
        int $employeeId,
        int $leaveTypeId,
        CarbonImmutable $windowStart,
        CarbonImmutable $windowEnd,
    ): float {
        $statuses = array_values(array_filter(
            array_map(static fn (RequestStatus $status): ?string => $status->blocksOverlap() ? $status->value : null, RequestStatus::cases()),
            static fn (?string $status): bool => $status !== null,
        ));

        return (float) LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->whereIn('status', $statuses)
            ->whereBetween('start_date', [
                $windowStart->startOfDay()->toDateTimeString(),
                $windowEnd->endOfDay()->toDateTimeString(),
            ])
            ->sum('days');
    }

    public function countsByStatus(): LeaveRequestCounts
    {
        return $this->countsForQuery(LeaveRequest::query());
    }

    public function countsByStatusForEmployee(int $employeeId): LeaveRequestCounts
    {
        return $this->countsForQuery(
            LeaveRequest::query()->where('employee_id', $employeeId),
        );
    }

    /**
     * @return list<LeaveRequest>
     */
    public function recentRequestsForEmployee(int $employeeId, int $limit): array
    {
        return LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->all();
    }

    /**
     * @return list<LeaveRequest>
     */
    public function recentRequestsForCompany(int $limit): array
    {
        return LeaveRequest::query()
            ->whereIn('status', [
                RequestStatus::Submitted,
                RequestStatus::Approved,
                RequestStatus::Rejected,
                RequestStatus::Cancelled,
            ])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->all();
    }

    public function toData(LeaveRequest $request): LeaveRequestData
    {
        $employeeId = (int) $request->getAttribute('employee_id');
        $leaveTypeId = (int) $request->getAttribute('leave_type_id');

        return $this->toDataWithNames(
            $request,
            $this->employees->findById($employeeId)?->name,
            $this->leaveTypes->findActiveById($leaveTypeId)?->name,
        );
    }

    /**
     * @param  array<int, string>  $leaveTypeNames
     */
    public function toDataWithoutEmployeeLookup(LeaveRequest $request, array $leaveTypeNames): LeaveRequestData
    {
        $leaveTypeId = (int) $request->getAttribute('leave_type_id');

        return $this->toDataWithNames($request, null, $leaveTypeNames[$leaveTypeId] ?? null);
    }

    /**
     * @param  Builder<LeaveRequest>  $query
     */
    private function countsForQuery(Builder $query): LeaveRequestCounts
    {
        $counts = $query
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return new LeaveRequestCounts(
            submitted: (int) ($counts->get(RequestStatus::Submitted->value) ?? 0),
            approved: (int) ($counts->get(RequestStatus::Approved->value) ?? 0),
            rejected: (int) ($counts->get(RequestStatus::Rejected->value) ?? 0),
            cancelled: (int) ($counts->get(RequestStatus::Cancelled->value) ?? 0),
        );
    }

    private function toDataWithNames(LeaveRequest $request, ?string $employeeName, ?string $leaveTypeName): LeaveRequestData
    {
        $startDate = $request->getAttribute('start_date');
        $endDate = $request->getAttribute('end_date');
        $submittedAt = $request->getAttribute('submitted_at');
        $status = $request->getAttribute('status');
        $days = $request->getAttribute('days');
        $backupEmployeeId = $request->getAttribute('backup_employee_id');
        $backupStatus = $request->getAttribute('backup_status');
        $backupIsApprover = $request->getAttribute('backup_is_approver');
        $handoverNote = $request->getAttribute('handover_note');
        $backupName = $backupEmployeeId !== null
            ? $this->employees->findById((int) $backupEmployeeId)?->name
            : null;

        return new LeaveRequestData(
            id: (int) $request->getKey(),
            employeeId: (int) $request->getAttribute('employee_id'),
            leaveTypeId: (int) $request->getAttribute('leave_type_id'),
            startDate: $startDate instanceof CarbonInterface ? CarbonImmutable::instance($startDate) : CarbonImmutable::parse((string) $startDate),
            endDate: $endDate instanceof CarbonInterface ? CarbonImmutable::instance($endDate) : CarbonImmutable::parse((string) $endDate),
            reason: (string) $request->getAttribute('reason'),
            attachmentDocumentId: $request->getAttribute('attachment_document_id') !== null
                ? (int) $request->getAttribute('attachment_document_id')
                : null,
            days: (float) $days,
            status: $status instanceof RequestStatus ? $status : RequestStatus::from((string) $status),
            submittedAt: $submittedAt instanceof CarbonInterface ? CarbonImmutable::instance($submittedAt) : null,
            employeeName: $employeeName,
            leaveTypeName: $leaveTypeName,
            backupEmployeeId: $backupEmployeeId !== null ? (int) $backupEmployeeId : null,
            backupStatus: $backupStatus !== null ? (string) $backupStatus : null,
            backupIsApprover: (bool) $backupIsApprover,
            handoverNote: $handoverNote !== null ? (string) $handoverNote : null,
            backupName: $backupName !== null ? (string) $backupName : null,
        );
    }
}
