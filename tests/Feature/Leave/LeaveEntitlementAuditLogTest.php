<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Leave\Models\AuditLog;
use Modules\Leave\Models\LeaveEntitlementRule;
use Tests\TestCase;

class LeaveEntitlementAuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_rule_update_writes_before_and_after_audit_entry(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $rule = LeaveEntitlementRule::factory()->create(['entitlement_days' => 6.00]);
        $rule->update(['entitlement_days' => 7.00]);

        $log = AuditLog::query()
            ->where('action', 'leave_entitlement_rule.updated')
            ->firstOrFail();

        $this->assertSame($user->getKey(), $log->getAttribute('actor_user_id'));
        $this->assertSame('6', (string) $log->beforeData()['entitlement_days']);
        $this->assertSame('7.00', (string) $log->afterData()['entitlement_days']);
    }
}
