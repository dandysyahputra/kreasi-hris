<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Modules\Leave\Models\LeaveEntitlementRule;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class PolicyBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_only_view_leave_configuration(): void
    {
        $admin = User::factory()->admin()->create();
        $leaveType = LeaveType::factory()->create();
        $rule = LeaveEntitlementRule::factory()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', LeaveType::class));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $leaveType));
        $this->assertFalse(Gate::forUser($admin)->allows('create', LeaveType::class));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $leaveType));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $leaveType));

        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', LeaveEntitlementRule::class));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $rule));
        $this->assertFalse(Gate::forUser($admin)->allows('create', LeaveEntitlementRule::class));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $rule));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $rule));
    }

    public function test_super_admin_can_manage_leave_configuration(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $leaveType = LeaveType::factory()->create();
        $rule = LeaveEntitlementRule::factory()->create();

        $this->assertTrue(Gate::forUser($superAdmin)->allows('viewAny', LeaveType::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('view', $leaveType));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', LeaveType::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $leaveType));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $leaveType));

        $this->assertTrue(Gate::forUser($superAdmin)->allows('viewAny', LeaveEntitlementRule::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('view', $rule));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', LeaveEntitlementRule::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $rule));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $rule));
    }
}
