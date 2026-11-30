<?php

declare(strict_types=1);

namespace Modules\Leave\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Leave\Enums\AttachmentRequirement;
use Modules\Leave\Enums\DayCountMode;
use Modules\Leave\Enums\LeaveUnit;
use Modules\Leave\Enums\QuotaPeriod;
use Modules\Leave\Models\LeaveType;

/**
 * @extends Factory<LeaveType>
 */
class LeaveTypeFactory extends Factory
{
    protected $model = LeaveType::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('LEAVE_???')),
            'name' => fake()->words(2, true),
            'unit' => LeaveUnit::Day,
            'day_count_mode' => DayCountMode::WorkingDay,
            'deducts_balance' => false,
            'attachment_requirement' => AttachmentRequirement::None,
            'min_notice_days' => 0,
            'min_tenure_months' => null,
            'allows_backdating' => false,
            'requires_arrival_time' => false,
            'latest_arrival_time' => null,
            'quota_limit' => null,
            'quota_period' => null,
            'is_active' => true,
        ];
    }

    public function annual(): static
    {
        return $this->state(fn (array $attributes): array => [
            'code' => 'ANNUAL_LEAVE',
            'name' => 'Cuti Tahunan',
            'unit' => LeaveUnit::Day,
            'day_count_mode' => DayCountMode::WorkingDay,
            'deducts_balance' => true,
            'min_tenure_months' => 3,
            'quota_period' => QuotaPeriod::Year,
        ]);
    }

    public function lateArrival(): static
    {
        return $this->state(fn (array $attributes): array => [
            'code' => 'LATE_ARRIVAL',
            'name' => 'Izin Datang Terlambat',
            'unit' => LeaveUnit::Occurrence,
            'day_count_mode' => DayCountMode::CalendarDay,
            'deducts_balance' => false,
            'quota_limit' => 3,
            'quota_period' => QuotaPeriod::Month,
            'requires_arrival_time' => true,
            'latest_arrival_time' => '12:00',
        ]);
    }
}
