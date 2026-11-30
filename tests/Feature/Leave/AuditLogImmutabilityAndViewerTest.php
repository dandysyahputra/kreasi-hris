<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Modules\Leave\Models\AuditLog;
use Tests\TestCase;

class AuditLogImmutabilityAndViewerTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_logs_are_append_only_and_cannot_be_updated_or_deleted(): void
    {
        $log = AuditLog::query()->create([
            'action' => 'test.action',
            'reason' => 'initial',
        ]);

        $this->expectException(LogicException::class);
        $log->update(['reason' => 'changed']);
    }

    public function test_audit_log_deletion_throws_exception(): void
    {
        $log = AuditLog::query()->create([
            'action' => 'test.action',
            'reason' => 'initial',
        ]);

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_super_admin_can_access_audit_log_resource(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        $this->get(route('filament.admin.resources.audit-logs.index'))
            ->assertOk();
    }

    public function test_regular_admin_cannot_access_audit_log_resource(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $this->get(route('filament.admin.resources.audit-logs.index'))
            ->assertForbidden();
    }
}
