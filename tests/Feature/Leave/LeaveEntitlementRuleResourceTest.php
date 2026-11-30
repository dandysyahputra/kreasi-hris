<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Filament\Resources\LeaveEntitlementRules\Pages\CreateLeaveEntitlementRule;
use App\Filament\Resources\LeaveEntitlementRules\Pages\ListLeaveEntitlementRules;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Leave\Models\LeaveEntitlementRule;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class LeaveEntitlementRuleResourceTest extends TestCase
{
    use RefreshDatabase;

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
}
