<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Filament\Resources\LeaveEntitlementRules\Pages\CreateLeaveEntitlementRule;
use App\Filament\Resources\LeaveEntitlementRules\Pages\EditLeaveEntitlementRule;
use App\Filament\Resources\LeaveEntitlementRules\Pages\ListLeaveEntitlementRules;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Leave\Contracts\AnnualEntitlementContract;
use Modules\Leave\Database\Seeders\LeaveEntitlementRuleSeeder;
use Modules\Leave\Database\Seeders\LeaveTypeSeeder;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveEntitlementRule;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class LeaveEntitlementRuleResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_admin_can_list_entitlement_rules(): void
    {
        $admin = User::factory()->admin()->create();
        $rule = LeaveEntitlementRule::factory()->create();

        $this->actingAs($admin);

        Livewire::test(ListLeaveEntitlementRules::class)
            ->assertCanSeeTableRecords([$rule]);
    }

    public function test_employee_cannot_access_entitlement_rule_resource(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/admin/leave-entitlement-rules')->assertForbidden();
    }

    public function test_admin_cannot_create_or_update_entitlement_rule(): void
    {
        $admin = User::factory()->admin()->create();
        $rule = LeaveEntitlementRule::factory()->create();

        $this->actingAs($admin);

        $this->get('/admin/leave-entitlement-rules/create')->assertForbidden();
        $this->get('/admin/leave-entitlement-rules/'.$rule->getRouteKey().'/edit')->assertForbidden();
    }

    public function test_super_admin_can_create_entitlement_rule(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $leaveType = LeaveType::factory()->annual()->create();

        $this->actingAs($superAdmin);

        Livewire::test(CreateLeaveEntitlementRule::class)
            ->fillForm([
                'leave_type_id' => $leaveType->id,
                'min_tenure_months' => 3,
                'max_tenure_months' => 11,
                'entitlement_days' => 6,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('leave_entitlement_rules', [
            'leave_type_id' => $leaveType->id,
            'min_tenure_months' => 3,
            'max_tenure_months' => 11,
        ]);
    }

    public function test_entitlement_rule_only_accepts_annual_leave(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $leaveType = LeaveType::factory()->create(['code' => 'SICK_LEAVE']);
        $this->actingAs($superAdmin);

        Livewire::test(CreateLeaveEntitlementRule::class)
            ->fillForm([
                'leave_type_id' => $leaveType->id,
                'min_tenure_months' => 0,
                'max_tenure_months' => 2,
                'entitlement_days' => 0,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['leave_type_id']);

        $this->assertDatabaseCount('leave_entitlement_rules', 0);
    }

    public function test_entitlement_ranges_must_be_ordered_and_must_not_overlap(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $leaveType = LeaveType::factory()->annual()->create();
        LeaveEntitlementRule::factory()->create([
            'leave_type_id' => $leaveType->id,
            'min_tenure_months' => 3,
            'max_tenure_months' => 11,
        ]);
        $this->actingAs($superAdmin);

        Livewire::test(CreateLeaveEntitlementRule::class)
            ->fillForm([
                'leave_type_id' => $leaveType->id,
                'min_tenure_months' => 10,
                'max_tenure_months' => 12,
                'entitlement_days' => 6,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['min_tenure_months']);

        Livewire::test(CreateLeaveEntitlementRule::class)
            ->fillForm([
                'leave_type_id' => $leaveType->id,
                'min_tenure_months' => 14,
                'max_tenure_months' => 12,
                'entitlement_days' => 6,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['min_tenure_months']);

        $this->assertDatabaseCount('leave_entitlement_rules', 1);
    }

    public function test_zero_day_entitlement_rule_is_valid(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $leaveType = LeaveType::factory()->annual()->create();
        $this->actingAs($superAdmin);

        Livewire::test(CreateLeaveEntitlementRule::class)
            ->fillForm([
                'leave_type_id' => $leaveType->id,
                'min_tenure_months' => 0,
                'max_tenure_months' => 2,
                'entitlement_days' => 0,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('leave_entitlement_rules', [
            'leave_type_id' => $leaveType->id,
            'min_tenure_months' => 0,
            'max_tenure_months' => 2,
            'entitlement_days' => '0.00',
        ]);
    }

    public function test_entitlement_rule_can_be_updated_without_overlapping_itself(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $leaveType = LeaveType::factory()->annual()->create();
        $rule = LeaveEntitlementRule::factory()->create([
            'leave_type_id' => $leaveType->id,
            'min_tenure_months' => 3,
            'max_tenure_months' => 11,
        ]);
        $this->actingAs($superAdmin);

        Livewire::test(EditLeaveEntitlementRule::class, ['record' => $rule->getRouteKey()])
            ->fillForm([
                'leave_type_id' => $rule->leave_type_id,
                'min_tenure_months' => 3,
                'max_tenure_months' => 11,
                'entitlement_days' => 6,
                'is_active' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('leave_entitlement_rules', [
            'id' => $rule->id,
            'min_tenure_months' => 3,
            'max_tenure_months' => 11,
        ]);
    }

    public function test_super_admin_can_preview_grants_without_writing_ledger_entries(): void
    {
        $this->travelTo('2026-12-01 10:00:00');
        $superAdmin = User::factory()->superAdmin()->create();
        $this->seed(LeaveTypeSeeder::class);
        $this->seed(LeaveEntitlementRuleSeeder::class);
        Employee::factory()->create(['join_date' => '2026-09-01']);
        Employee::factory()->create(['join_date' => '2026-10-15']);
        $this->actingAs($superAdmin);

        $asOfDate = CarbonImmutable::today((string) config('app.display_timezone'));
        $this->assertSame('2026-12-01', $asOfDate->toDateString());
        $preview = $this->app->make(AnnualEntitlementContract::class)->preview($asOfDate);
        $this->assertSame(1, $preview->eligibleEmployeeCount);
        $this->assertSame(6.0, $preview->totalEntitlementDays);

        Livewire::test(ListLeaveEntitlementRules::class)
            ->callAction('previewAnnualGrant')
            ->assertNotified('Pratinjau grant selesai');

        $this->assertDatabaseCount('leave_balance_entries', 0);
    }

    public function test_super_admin_can_run_annual_grants_idempotently(): void
    {
        $this->travelTo('2026-12-01 10:00:00');
        $superAdmin = User::factory()->superAdmin()->create();
        $this->seed(LeaveTypeSeeder::class);
        $this->seed(LeaveEntitlementRuleSeeder::class);
        $employee = Employee::factory()->create(['join_date' => '2026-09-01']);
        $this->actingAs($superAdmin);
        $page = Livewire::test(ListLeaveEntitlementRules::class);

        $asOfDate = CarbonImmutable::today((string) config('app.display_timezone'));
        $preview = $this->app->make(AnnualEntitlementContract::class)->preview($asOfDate);
        $this->assertSame(1, $preview->eligibleEmployeeCount);

        $page->callAction('runAnnualGrant')
            ->assertNotified('Proses grant selesai');
        $page->callAction('runAnnualGrant')
            ->assertNotified('Proses grant selesai');

        $entry = LeaveBalanceEntry::query()->sole();
        $this->assertSame(LeaveBalanceEntryType::Accrual, $entry->getAttribute('entry_type'));
        $this->assertSame('6.00', (string) $entry->getAttribute('amount_days'));
        $this->assertSame($superAdmin->id, $entry->actor_user_id);
        $this->assertSame($employee->id, $entry->employee_id);
    }

    public function test_admin_cannot_see_annual_grant_actions(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test(ListLeaveEntitlementRules::class)
            ->assertActionHidden('previewAnnualGrant')
            ->assertActionHidden('runAnnualGrant');
    }
}
