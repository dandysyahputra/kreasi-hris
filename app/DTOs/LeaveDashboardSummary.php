<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class LeaveDashboardSummary
{
    public function __construct(
        public int $submittedTotal,
        public int $waitingApproval,
        public int $approved,
        public int $rejected,
        public ?float $annualLeaveBalance,
    ) {}
}
