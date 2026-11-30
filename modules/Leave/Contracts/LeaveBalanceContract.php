<?php

declare(strict_types=1);

namespace Modules\Leave\Contracts;

use Carbon\CarbonImmutable;
use Modules\Identity\Enums\UserRole;

interface LeaveBalanceContract
{
    public function balanceFor(int $employeeId, int $leaveTypeId, ?CarbonImmutable $asOfDate = null): float;

    public function annualBalanceFor(int $employeeId): float;

    public function correctBalance(
        int $employeeId,
        int $leaveTypeId,
        float $amountDays,
        string $reason,
        string $discussedWith,
        int $actorUserId,
        UserRole $actorRole,
    ): void;
}
