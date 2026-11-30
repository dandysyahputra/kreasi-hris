<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\Models\LeaveBalanceEntry;

final class LeaveBalanceRepository implements LeaveBalanceContract
{
    public function __construct(
        private readonly LeaveTypeContract $leaveTypes,
        private readonly PostLeaveBalanceCorrection $correction,
    ) {}

    public function balanceFor(int $employeeId, int $leaveTypeId, ?CarbonImmutable $asOfDate = null): float
    {
        $query = LeaveBalanceEntry::query()
            ->where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId);

        if ($asOfDate !== null) {
            $query->where('effective_date', '<=', $asOfDate->toDateString());
        }

        return (float) $query->sum('amount_days');
    }

    public function annualBalanceFor(int $employeeId): float
    {
        $leaveType = $this->leaveTypes->findByCode('ANNUAL_LEAVE');

        if ($leaveType === null) {
            return 0.0;
        }

        return $this->balanceFor($employeeId, (int) $leaveType->id);
    }

    public function correctBalance(
        int $employeeId,
        int $leaveTypeId,
        float $amountDays,
        string $reason,
        string $discussedWith,
        int $actorUserId,
        UserRole $actorRole,
    ): void {
        $this->correction->handle(
            employeeId: $employeeId,
            leaveTypeId: $leaveTypeId,
            amountDays: $amountDays,
            reason: $reason,
            discussedWith: $discussedWith,
            actorUserId: $actorUserId,
            actorRole: $actorRole,
        );
    }

    public function balanceForUpdate(int $employeeId, int $leaveTypeId): float
    {
        return (float) LeaveBalanceEntry::query()
            ->where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->lockForUpdate()
            ->sum('amount_days');
    }
}
