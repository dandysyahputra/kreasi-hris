<?php

declare(strict_types=1);

namespace Modules\Leave\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Leave\Models\LeaveEntitlementRule;
use Modules\Leave\Models\LeaveType;

/**
 * @extends Factory<LeaveEntitlementRule>
 */
class LeaveEntitlementRuleFactory extends Factory
{
    protected $model = LeaveEntitlementRule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'leave_type_id' => LeaveType::factory(),
            'min_tenure_months' => 0,
            'max_tenure_months' => null,
            'entitlement_days' => 12.00,
            'is_active' => true,
        ];
    }
}
