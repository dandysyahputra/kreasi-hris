<?php

declare(strict_types=1);

namespace App\Actions;

use App\DTOs\EmployeeDashboardSummary;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\DTOs\LeaveQuotaSummaryData;
use Modules\Leave\DTOs\LeaveRequestCounts;

final class GetEmployeeDashboardSummary
{
    public function __construct(
        private readonly EmployeeContract $employees,
        private readonly LeaveBalanceContract $leaveBalances,
        private readonly LeaveRequestContract $leaveRequests,
        private readonly LeaveTypeContract $leaveTypes,
    ) {}

    public function handle(): EmployeeDashboardSummary
    {
        $userId = Auth::id();

        $employee = $userId === null
            ? null
            : $this->employees->findByUserId((int) $userId);

        if ($employee === null) {
            return new EmployeeDashboardSummary(
                employeeId: null,
                employeeName: null,
                annualLeaveBalance: null,
                lateArrivalQuota: null,
                counts: new LeaveRequestCounts(
                    submitted: 0,
                    approved: 0,
                    rejected: 0,
                    cancelled: 0,
                ),
                recentRequests: [],
                pendingApprovals: [],
                pendingApprovalCount: 0,
            );
        }

        $user = Auth::user();
        $pendingApprovals = $user instanceof User
            && $user->role === UserRole::Employee
            && $employee->isActive
                ? $this->leaveRequests->pendingDirectReports($employee->id)
                : [];

        return new EmployeeDashboardSummary(
            employeeId: $employee->id,
            employeeName: $employee->name,
            annualLeaveBalance: $this->leaveBalances->annualBalanceFor($employee->id),
            lateArrivalQuota: $this->lateArrivalQuota($employee->id),
            counts: $this->leaveRequests->countsByStatusForEmployee($employee->id),
            recentRequests: $this->leaveRequests->recentForEmployee($employee->id),
            pendingApprovals: array_slice($pendingApprovals, 0, 5),
            pendingApprovalCount: count($pendingApprovals),
        );
    }

    private function lateArrivalQuota(int $employeeId): ?LeaveQuotaSummaryData
    {
        $leaveType = $this->leaveTypes->findByCode('LATE_ARRIVAL');

        if ($leaveType === null) {
            return null;
        }

        return $this->leaveRequests->monthlyQuotaFor($employeeId, $leaveType->id);
    }
}
