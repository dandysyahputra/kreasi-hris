<?php

declare(strict_types=1);

namespace App\DTOs;

use Modules\Leave\DTOs\LeaveQuotaSummaryData;
use Modules\Leave\DTOs\LeaveRequestCounts;
use Modules\Leave\DTOs\LeaveRequestData;

final readonly class EmployeeDashboardSummary
{
    /**
     * @param  list<LeaveRequestData>  $recentRequests
     * @param  list<LeaveRequestData>  $pendingApprovals
     */
    public function __construct(
        public ?int $employeeId,
        public ?string $employeeName,
        public ?float $annualLeaveBalance,
        public ?LeaveQuotaSummaryData $lateArrivalQuota,
        public LeaveRequestCounts $counts,
        public array $recentRequests,
        public array $pendingApprovals = [],
        public int $pendingApprovalCount = 0,
    ) {}
}
