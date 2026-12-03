<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Modules\Leave\Models\LeaveEntitlementRule;
use Modules\Leave\Models\LeaveType;

final class ResolveAnnualEntitlementGrant
{
    /**
     * @return array{entitlementDays: float, referenceId: string}|null
     */
    public function handle(LeaveType $leaveType, CarbonImmutable $joinDate, CarbonImmutable $asOfDate): ?array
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

        return [
            'entitlementDays' => $entitlementDays,
            'referenceId' => $this->referenceId($rule, $joinDate, $tenureMonths),
        ];
    }

    private function tenureMonths(CarbonImmutable $joinDate, CarbonImmutable $asOfDate): int
    {
        $months = ($asOfDate->year - $joinDate->year) * 12 + ($asOfDate->month - $joinDate->month);

        if ($months <= 0) {
            return 0;
        }

        if ($asOfDate->toDateString() < $joinDate->addMonthsNoOverflow($months)->toDateString()) {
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
