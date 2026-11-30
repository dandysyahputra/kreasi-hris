<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

use Carbon\CarbonImmutable;

final readonly class LeaveQuotaSummaryData
{
    public function __construct(
        public int $leaveTypeId,
        public string $leaveTypeName,
        public float $quotaLimit,
        public float $quotaUsed,
        public float $quotaRemaining,
        public CarbonImmutable $periodStart,
        public CarbonImmutable $periodEnd,
        public string $unit,
    ) {}
}
