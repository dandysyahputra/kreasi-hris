<?php

declare(strict_types=1);

namespace App\Actions;

use App\DTOs\LeaveDashboardSummary;
use Illuminate\Support\Facades\Auth;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Contracts\LeaveTypeContract;

final class GetLeaveDashboardSummary
{
    public function handle(): LeaveDashboardSummary
    {
        $counts = app(LeaveRequestContract::class)->countsByStatus();

        return new LeaveDashboardSummary(
            submittedTotal: $counts->submitted + $counts->approved + $counts->rejected + $counts->cancelled,
            waitingApproval: $counts->submitted,
            approved: $counts->approved,
            rejected: $counts->rejected,
            annualLeaveBalance: $this->annualLeaveBalance(),
        );
    }

    private function annualLeaveBalance(): ?float
    {
        $userId = Auth::id();

        if ($userId === null) {
            return null;
        }

        $employee = app(EmployeeContract::class)->findByUserId((int) $userId);

        if ($employee === null) {
            return null;
        }

        $leaveType = app(LeaveTypeContract::class)->findByCode('ANNUAL_LEAVE');

        if ($leaveType === null) {
            return null;
        }

        return app(LeaveBalanceContract::class)->balanceFor($employee->id, $leaveType->id);
    }
}
