<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Leave\Database\Seeders\LeaveTypeSeeder;
use Modules\Leave\Enums\QuotaPeriod;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class LeaveTypeSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_leave_types_are_seeded(): void
    {
        $this->seed(LeaveTypeSeeder::class);

        $this->assertDatabaseHas('leave_types', ['code' => 'ANNUAL_LEAVE', 'deducts_balance' => true]);
        $this->assertDatabaseHas('leave_types', ['code' => 'SICK_LEAVE', 'attachment_requirement' => 'optional']);
        $this->assertDatabaseHas('leave_types', ['code' => 'LATE_ARRIVAL', 'quota_limit' => 3, 'quota_period' => 'month']);
        $this->assertDatabaseHas('leave_types', ['code' => 'MARRIAGE_LEAVE', 'quota_limit' => 3]);
        $this->assertDatabaseHas('leave_types', ['code' => 'MATERNITY_LEAVE', 'quota_limit' => 90]);
        $this->assertDatabaseHas('leave_types', [
            'code' => 'DINAS_LUAR_KOTA',
            'name' => 'Izin Dinas Luar Kota',
            'unit' => 'day',
            'day_count_mode' => 'calendar_day',
            'deducts_balance' => false,
            'attachment_requirement' => 'none',
            'min_notice_days' => 0,
            'allows_backdating' => true,
            'quota_limit' => null,
            'quota_period' => null,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('leave_types', ['code' => 'ANNUAL_LEAVE', 'min_tenure_months' => 3]);
        $this->assertDatabaseHas('leave_types', ['code' => 'LATE_ARRIVAL', 'min_tenure_months' => null]);

        $lateArrival = LeaveType::query()->where('code', 'LATE_ARRIVAL')->firstOrFail();

        $this->assertTrue($lateArrival->requires_arrival_time);
        $this->assertSame('12:00', substr((string) $lateArrival->latest_arrival_time, 0, 5));
        $this->assertSame(6, LeaveType::query()->count());
    }

    public function test_migration_repairs_legacy_annual_leave_quota_configuration(): void
    {
        $leaveType = LeaveType::factory()->annual()->create([
            'quota_period' => QuotaPeriod::Year,
        ]);

        /** @var Migration $migration */
        $migration = require database_path('migrations/2026_12_03_132100_normalize_annual_leave_quota_configuration.php');
        $migration->up();

        $this->assertDatabaseHas('leave_types', [
            'id' => $leaveType->id,
            'quota_limit' => null,
            'quota_period' => null,
        ]);
    }
}
