<?php

declare(strict_types=1);

namespace App\Actions;

use App\DTOs\LeaveDashboardSummary;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Contracts\LeaveTypeContract;

final class GetLeaveDashboardSummary
{
    public function __construct(
        private readonly EmployeeContract $employees,
        private readonly LeaveBalanceContract $leaveBalances,
        private readonly LeaveRequestContract $leaveRequests,
        private readonly LeaveTypeContract $leaveTypes,
    ) {}

    public function handle(): LeaveDashboardSummary
    {
        $counts = $this->leaveRequests->countsByStatus();
        $activeEmployees = $this->employees->activeEmployees();
        $annualLeaveBalance = 0.0;
        $annualLeaveType = $this->leaveTypes->findByCode('ANNUAL_LEAVE');

        if ($annualLeaveType !== null) {
            foreach ($activeEmployees as $employee) {
                $annualLeaveBalance += $this->leaveBalances->balanceFor($employee->id, $annualLeaveType->id);
            }
        }

        return new LeaveDashboardSummary(
            submittedTotal: $counts->submitted + $counts->approved + $counts->rejected + $counts->cancelled,
            waitingApproval: $counts->submitted,
            approved: $counts->approved,
            rejected: $counts->rejected,
            activeEmployeeCount: count($activeEmployees),
            annualLeaveBalance: $annualLeaveBalance,
            recentRequests: $this->leaveRequests->recentForCompany(),
        );
    }
}
