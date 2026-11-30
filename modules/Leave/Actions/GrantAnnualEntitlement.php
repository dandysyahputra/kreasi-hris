<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\DTOs\LeaveBalanceEntryData;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveEntitlementRule;
use Modules\Leave\Models\LeaveType;

final class GrantAnnualEntitlement
{
    public function __construct(
        private readonly PostLeaveBalanceEntry $postEntry,
        private readonly LeaveBalanceContract $balances,
    ) {}

    public function handle(int $employeeId, CarbonImmutable $joinDate, LeaveType $leaveType, CarbonImmutable $asOfDate, ?int $actorUserId = null): ?LeaveBalanceEntry
    {
        $tenureMonths = $this->tenureMonths($joinDate, $asOfDate);

        $rule = $this->resolveRule($leaveType, $tenureMonths);
        if ($rule === null) {
            return null;
        }

        $entitlementDays = (float) $rule->getAttribute('entitlement_days');
        if ($entitlementDays <= 0.0) {
            return null;
        }

        $referenceId = $this->referenceId($rule, $joinDate, $tenureMonths);

        return DB::transaction(function () use ($employeeId, $leaveType, $asOfDate, $actorUserId, $entitlementDays, $referenceId): ?LeaveBalanceEntry {
            $accrualExists = LeaveBalanceEntry::query()
                ->where('employee_id', $employeeId)
                ->where('leave_type_id', (int) $leaveType->getKey())
                ->where('entry_type', LeaveBalanceEntryType::Accrual)
                ->where('reference_type', 'entitlement_rule')
                ->where('reference_id', $referenceId)
                ->lockForUpdate()
                ->exists();

            if ($accrualExists) {
                return null;
            }

            $balance = $this->balances->balanceFor($employeeId, (int) $leaveType->getKey());

            if ($balance > 0.0) {
                $this->postEntry->handle(new LeaveBalanceEntryData(
                    employeeId: $employeeId,
                    leaveTypeId: (int) $leaveType->getKey(),
                    entryType: LeaveBalanceEntryType::Expiry,
                    amountDays: -$balance,
                    effectiveDate: $asOfDate,
                    referenceType: 'entitlement_rule',
                    referenceId: $referenceId.':expiry',
                    reason: 'Saldo lama kedaluwarsa sebelum hak cuti baru.',
                    actorUserId: $actorUserId,
                ));
            }

            return $this->postEntry->handle(new LeaveBalanceEntryData(
                employeeId: $employeeId,
                leaveTypeId: (int) $leaveType->getKey(),
                entryType: LeaveBalanceEntryType::Accrual,
                amountDays: $entitlementDays,
                effectiveDate: $asOfDate,
                referenceType: 'entitlement_rule',
                referenceId: $referenceId,
                reason: 'Grant hak cuti berdasarkan masa kerja.',
                actorUserId: $actorUserId,
            ));
        });
    }

    private function tenureMonths(CarbonImmutable $joinDate, CarbonImmutable $asOfDate): int
    {
        $months = ($asOfDate->year - $joinDate->year) * 12 + ($asOfDate->month - $joinDate->month);
        if ($months <= 0) {
            return 0;
        }

        if ($asOfDate->lt($joinDate->addMonthsNoOverflow($months))) {
            $months--;
        }

        return max(0, $months);
    }

    private function resolveRule(LeaveType $leaveType, int $tenureMonths): ?LeaveEntitlementRule
    {
        return LeaveEntitlementRule::query()
            ->where('leave_type_id', (int) $leaveType->getKey())
            ->where('is_active', true)
            ->where('min_tenure_months', '<=', $tenureMonths)
            ->where(function ($query) use ($tenureMonths): void {
                $query->whereNull('max_tenure_months')
                    ->orWhere('max_tenure_months', '>=', $tenureMonths);
            })
            ->orderByDesc('min_tenure_months')
            ->first();
    }

    private function referenceId(LeaveEntitlementRule $rule, CarbonImmutable $joinDate, int $tenureMonths): string
    {
        $ruleId = (int) $rule->getKey();
        $maxTenureMonths = $rule->getAttribute('max_tenure_months');

        $cycleMonths = $maxTenureMonths === null
            ? intdiv($tenureMonths, 12) * 12
            : (int) $rule->getAttribute('min_tenure_months');

        return $ruleId.':cycle:'.$joinDate->addMonthsNoOverflow($cycleMonths)->toDateString();
    }
}
