<?php

declare(strict_types=1);

namespace App\DTOs;

use Modules\Leave\DTOs\LeaveRequestData;

final readonly class LeaveDashboardSummary
{
    /**
     * @param  list<LeaveRequestData>  $recentRequests
     */
    public function __construct(
        public int $submittedTotal,
        public int $waitingApproval,
        public int $approved,
        public int $rejected,
        public int $activeEmployeeCount,
        public float $annualLeaveBalance,
        public array $recentRequests,
    ) {}
}
