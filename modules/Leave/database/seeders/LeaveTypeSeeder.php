<?php

declare(strict_types=1);

namespace Modules\Leave\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Leave\Enums\AttachmentRequirement;
use Modules\Leave\Enums\DayCountMode;
use Modules\Leave\Enums\LeaveUnit;
use Modules\Leave\Enums\QuotaPeriod;
use Modules\Leave\Models\LeaveType;

final class LeaveTypeSeeder extends Seeder
{
    /**
     * Default PRD §7 values are [ASUMSI]/[VERIFIKASI] pending owner confirmation.
     * Seeder is idempotent by leave type code.
     */
    public function run(): void
    {
        $defaults = [
            [
                'code' => 'ANNUAL_LEAVE',
                'name' => 'Cuti Tahunan',
                'unit' => LeaveUnit::Day,
                'day_count_mode' => DayCountMode::WorkingDay,
                'deducts_balance' => true,
                'attachment_requirement' => AttachmentRequirement::None,
                'min_notice_days' => 0,
                'min_tenure_months' => 3,
                'allows_backdating' => false,
                'requires_arrival_time' => false,
                'latest_arrival_time' => null,
                'quota_limit' => null,
                'quota_period' => QuotaPeriod::Year,
                'is_active' => true,
            ],
            [
                'code' => 'SICK_LEAVE',
                'name' => 'Sakit',
                'unit' => LeaveUnit::Day,
                'day_count_mode' => DayCountMode::WorkingDay,
                'deducts_balance' => false,
                'attachment_requirement' => AttachmentRequirement::Optional,
                'min_notice_days' => 0,
                'min_tenure_months' => null,
                'allows_backdating' => true,
                'requires_arrival_time' => false,
                'latest_arrival_time' => null,
                'quota_limit' => null,
                'quota_period' => null,
                'is_active' => true,
            ],
            [
                'code' => 'LATE_ARRIVAL',
                'name' => 'Izin Datang Terlambat',
                'unit' => LeaveUnit::Occurrence,
                'day_count_mode' => DayCountMode::CalendarDay,
                'deducts_balance' => false,
                'attachment_requirement' => AttachmentRequirement::None,
                'min_notice_days' => 0,
                'min_tenure_months' => null,
                'allows_backdating' => false,
                'requires_arrival_time' => true,
                'latest_arrival_time' => '12:00',
                'quota_limit' => 3,
                'quota_period' => QuotaPeriod::Month,
                'is_active' => true,
            ],
            [
                'code' => 'MARRIAGE_LEAVE',
                'name' => 'Izin Menikah',
                'unit' => LeaveUnit::Day,
                'day_count_mode' => DayCountMode::CalendarDay,
                'deducts_balance' => false,
                'attachment_requirement' => AttachmentRequirement::Optional,
                'min_notice_days' => 0,
                'min_tenure_months' => null,
                'allows_backdating' => false,
                'requires_arrival_time' => false,
                'latest_arrival_time' => null,
                'quota_limit' => 3,
                'quota_period' => QuotaPeriod::Occurrence,
                'is_active' => true,
            ],
            [
                'code' => 'MATERNITY_LEAVE',
                'name' => 'Cuti Melahirkan',
                'unit' => LeaveUnit::Day,
                'day_count_mode' => DayCountMode::CalendarDay,
                'deducts_balance' => false,
                'attachment_requirement' => AttachmentRequirement::Optional,
                'min_notice_days' => 0,
                'min_tenure_months' => null,
                'allows_backdating' => false,
                'requires_arrival_time' => false,
                'latest_arrival_time' => null,
                'quota_limit' => 90,
                'quota_period' => QuotaPeriod::Occurrence,
                'is_active' => true,
            ],
            [
                'code' => 'DINAS_LUAR_KOTA',
                'name' => 'Izin Dinas Luar Kota',
                'unit' => LeaveUnit::Day,
                'day_count_mode' => DayCountMode::CalendarDay,
                'deducts_balance' => false,
                'attachment_requirement' => AttachmentRequirement::None,
                'min_notice_days' => 0,
                'min_tenure_months' => null,
                'allows_backdating' => true,
                'requires_arrival_time' => false,
                'latest_arrival_time' => null,
                'quota_limit' => null,
                'quota_period' => null,
                'is_active' => true,
            ],
        ];

        foreach ($defaults as $default) {
            LeaveType::query()->updateOrCreate(
                ['code' => $default['code']],
                $default,
            );
        }
    }
}
