<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

use Carbon\CarbonImmutable;
use Modules\Leave\Enums\LeaveBalanceEntryType;

final readonly class LeaveBalanceEntryData
{
    public function __construct(
        public int $employeeId,
        public int $leaveTypeId,
        public LeaveBalanceEntryType $entryType,
        public float $amountDays,
        public CarbonImmutable $effectiveDate,
        public string $referenceType,
        public string $referenceId,
        public ?string $reason = null,
        public ?int $actorUserId = null,
        public ?string $discussedWith = null,
    ) {}
}
