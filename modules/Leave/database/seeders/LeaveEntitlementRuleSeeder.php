<?php

declare(strict_types=1);

namespace Modules\Leave\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Leave\Models\LeaveEntitlementRule;
use Modules\Leave\Models\LeaveType;

final class LeaveEntitlementRuleSeeder extends Seeder
{
    /**
     * Default PRD §7 / R4 values are [ASUMSI]/[VERIFIKASI] pending owner confirmation.
     * Seeder is idempotent by leave type + tenure range.
     */
    public function run(): void
    {
        $annualLeave = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->first();
        if ($annualLeave === null) {
            return;
        }

        $rules = [
            ['min_tenure_months' => 0, 'max_tenure_months' => 2, 'entitlement_days' => 0.00],
            ['min_tenure_months' => 3, 'max_tenure_months' => 11, 'entitlement_days' => 6.00],
            ['min_tenure_months' => 12, 'max_tenure_months' => null, 'entitlement_days' => 12.00],
        ];

        foreach ($rules as $rule) {
            LeaveEntitlementRule::query()->updateOrCreate(
                [
                    'leave_type_id' => $annualLeave->getKey(),
                    'min_tenure_months' => $rule['min_tenure_months'],
                    'max_tenure_months' => $rule['max_tenure_months'],
                ],
                [
                    'entitlement_days' => $rule['entitlement_days'],
                    'is_active' => true,
                ],
            );
        }
    }
}
