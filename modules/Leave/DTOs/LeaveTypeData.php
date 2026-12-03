<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

final readonly class LeaveTypeData
{
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public string $unit,
        public string $dayCountMode,
        public bool $deductsBalance,
        public string $attachmentRequirement,
        public int $minNoticeDays,
        public bool $allowsBackdating,
        public ?int $quotaLimit,
        public ?string $quotaPeriod,
        public bool $isActive,
        public ?int $minTenureMonths = null,
        public bool $requiresArrivalTime = false,
        public ?string $latestArrivalTime = null,
        public bool $requiresBackup = false,
    ) {}
}
