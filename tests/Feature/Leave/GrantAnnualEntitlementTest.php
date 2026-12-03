<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Employee\Models\Employee;
use Modules\Leave\Actions\GrantAnnualEntitlement;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\Database\Seeders\LeaveEntitlementRuleSeeder;
use Modules\Leave\Database\Seeders\LeaveTypeSeeder;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class GrantAnnualEntitlementTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_reaching_three_months_gets_six_days_once(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        $this->seed(LeaveEntitlementRuleSeeder::class);

        $employee = Employee::factory()->create([
            'join_date' => '2026-09-01',
        ]);
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();
        $asOf = CarbonImmutable::parse('2026-12-01');

        $action = $this->app->make(GrantAnnualEntitlement::class);
        $joinDate = CarbonImmutable::parse('2026-09-01');
        $entry = $action->handle((int) $employee->id, $joinDate, $leaveType, $asOf);
        $second = $action->handle((int) $employee->id, $joinDate, $leaveType, $asOf);

        $this->assertNotNull($entry);
        $this->assertNull($second);
        $this->assertDatabaseCount('leave_balance_entries', 1);
        $this->assertDatabaseHas('leave_balance_entries', [
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'entry_type' => LeaveBalanceEntryType::Accrual->value,
            'amount_days' => '6.00',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave_balance_entry.accrual',
            'auditable_type' => LeaveBalanceEntry::class,
            'auditable_id' => $entry->getKey(),
        ]);
    }

    public function test_date_only_tenure_boundary_is_stable_across_timezones(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        $this->seed(LeaveEntitlementRuleSeeder::class);

        $employee = Employee::factory()->create(['join_date' => '2026-09-01']);
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();
        $entry = $this->app->make(GrantAnnualEntitlement::class)->handle(
            (int) $employee->getKey(),
            CarbonImmutable::parse('2026-09-01'),
            $leaveType,
            CarbonImmutable::parse('2026-12-01', (string) config('app.display_timezone')),
        );

        $this->assertNotNull($entry);
        $this->assertSame('6.00', (string) $entry->getAttribute('amount_days'));
    }

    public function test_employee_under_three_months_gets_no_entitlement(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        $this->seed(LeaveEntitlementRuleSeeder::class);

        $employee = Employee::factory()->create(['join_date' => '2026-10-15']);
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();

        $entry = $this->app->make(GrantAnnualEntitlement::class)
            ->handle((int) $employee->id, CarbonImmutable::parse('2026-10-15'), $leaveType, CarbonImmutable::parse('2026-12-01'));

        $this->assertNull($entry);
        $this->assertDatabaseCount('leave_balance_entries', 0);
    }

    public function test_employee_with_twelve_months_gets_twelve_days(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        $this->seed(LeaveEntitlementRuleSeeder::class);

        $employee = Employee::factory()->create(['join_date' => '2025-11-01']);
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();

        $entry = $this->app->make(GrantAnnualEntitlement::class)
            ->handle((int) $employee->id, CarbonImmutable::parse('2025-11-01'), $leaveType, CarbonImmutable::parse('2026-11-01'));

        $this->assertNotNull($entry);
        $this->assertSame('12.00', (string) $entry->getAttribute('amount_days'));
    }

    public function test_month_end_join_date_uses_no_overflow_tenure(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        $this->seed(LeaveEntitlementRuleSeeder::class);

        $employee = Employee::factory()->create(['join_date' => '2026-08-31']);
        $action = $this->app->make(GrantAnnualEntitlement::class);
        $joinDate = CarbonImmutable::parse('2026-08-31');

        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();
        $employeeId = (int) $employee->getKey();

        $tooEarly = $action->handle($employeeId, $joinDate, $leaveType, CarbonImmutable::parse('2026-11-29'));
        $entry = $action->handle($employeeId, $joinDate, $leaveType, CarbonImmutable::parse('2026-11-30'));

        $this->assertNull($tooEarly);
        $this->assertNotNull($entry);
        $this->assertSame('6.00', (string) $entry->getAttribute('amount_days'));
    }

    public function test_annual_entitlement_uses_join_date_anniversary_cycle(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        $this->seed(LeaveEntitlementRuleSeeder::class);

        $employee = Employee::factory()->create(['join_date' => '2025-11-15']);
        $action = $this->app->make(GrantAnnualEntitlement::class);
        $joinDate = CarbonImmutable::parse('2025-11-15');
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();
        $employeeId = (int) $employee->getKey();

        $first = $action->handle($employeeId, $joinDate, $leaveType, CarbonImmutable::parse('2026-11-20'));
        $duplicate = $action->handle($employeeId, $joinDate, $leaveType, CarbonImmutable::parse('2026-12-01'));
        $nextCycle = $action->handle($employeeId, $joinDate, $leaveType, CarbonImmutable::parse('2027-11-16'));

        $this->assertNotNull($first);
        $this->assertNull($duplicate);
        $this->assertNotNull($nextCycle);
        $this->assertStringEndsWith(':cycle:2026-11-15', (string) $first->getAttribute('reference_id'));
        $this->assertStringEndsWith(':cycle:2027-11-15', (string) $nextCycle->getAttribute('reference_id'));
        $this->assertDatabaseCount('leave_balance_entries', 3);
        $this->assertDatabaseHas('leave_balance_entries', [
            'employee_id' => $employeeId,
            'reference_type' => 'entitlement_rule',
            'reference_id' => $first->getAttribute('reference_id'),
        ]);
        $this->assertDatabaseHas('leave_balance_entries', [
            'employee_id' => $employeeId,
            'entry_type' => LeaveBalanceEntryType::Expiry->value,
            'amount_days' => '-12.00',
            'reference_id' => $nextCycle->getAttribute('reference_id').':expiry',
        ]);
        $this->assertSame(12.0, $this->app->make(LeaveBalanceContract::class)->balanceFor($employeeId, (int) $leaveType->getKey()));
    }

    public function test_unused_balance_expires_before_new_entitlement(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        $this->seed(LeaveEntitlementRuleSeeder::class);

        $employee = Employee::factory()->create(['join_date' => '2026-09-01']);
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();
        $employeeId = (int) $employee->getKey();
        $leaveTypeId = (int) $leaveType->getKey();

        LeaveBalanceEntry::factory()->create([
            'employee_id' => $employeeId,
            'leave_type_id' => $leaveTypeId,
            'entry_type' => LeaveBalanceEntryType::Accrual,
            'amount_days' => 4.00,
            'effective_date' => '2026-01-01',
        ]);

        $entry = $this->app->make(GrantAnnualEntitlement::class)
            ->handle($employeeId, CarbonImmutable::parse('2026-09-01'), $leaveType, CarbonImmutable::parse('2026-12-01'));

        $this->assertNotNull($entry);
        $this->assertSame('6.00', (string) $entry->getAttribute('amount_days'));
        $this->assertDatabaseHas('leave_balance_entries', [
            'employee_id' => $employeeId,
            'leave_type_id' => $leaveTypeId,
            'entry_type' => LeaveBalanceEntryType::Expiry->value,
            'amount_days' => '-4.00',
            'reference_id' => $entry->getAttribute('reference_id').':expiry',
        ]);
        $this->assertSame(6.0, $this->app->make(LeaveBalanceContract::class)->balanceFor($employeeId, $leaveTypeId));
    }
}
