<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Employee\Models\Employee;
use Modules\Leave\Database\Seeders\LeaveEntitlementRuleSeeder;
use Modules\Leave\Database\Seeders\LeaveTypeSeeder;
use Tests\TestCase;

class GrantAnnualEntitlementsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_grants_active_employees_only_and_is_idempotent(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        $this->seed(LeaveEntitlementRuleSeeder::class);

        Employee::factory()->create(['join_date' => '2026-09-01']);
        Employee::factory()->inactive()->create(['join_date' => '2026-09-01']);

        $this->artisan('leave:grant-annual-entitlements', ['--date' => '2026-12-01'])
            ->assertSuccessful();
        $this->artisan('leave:grant-annual-entitlements', ['--date' => '2026-12-01'])
            ->assertSuccessful();

        $this->assertDatabaseCount('leave_balance_entries', 1);
    }
}
