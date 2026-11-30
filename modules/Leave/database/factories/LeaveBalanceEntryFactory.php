<?php

declare(strict_types=1);

namespace Modules\Leave\Database\Factories;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveType;

/**
 * @extends Factory<LeaveBalanceEntry>
 */
class LeaveBalanceEntryFactory extends Factory
{
    protected $model = LeaveBalanceEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => 1,
            'leave_type_id' => LeaveType::factory()->annual(),
            'entry_type' => LeaveBalanceEntryType::Accrual,
            'amount_days' => 6.00,
            'effective_date' => CarbonImmutable::parse('2026-12-01'),
            'reference_type' => 'entitlement_rule',
            'reference_id' => '1:2026',
            'reason' => null,
            'actor_user_id' => null,
        ];
    }
}
