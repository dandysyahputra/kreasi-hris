<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Filament\Resources\AuditLogs\Pages\ManageAuditLogs;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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

    public function test_super_admin_can_filter_audit_logs_and_view_a_redacted_detail(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $actor = User::factory()->create(['name' => 'Aktor Audit']);
        $matchingLog = AuditLog::query()->create([
            'action' => 'user.updated',
            'auditable_type' => 'user',
            'auditable_id' => 42,
            'actor_user_id' => $actor->id,
            'before' => [
                'email' => 'lama@kreasi.test',
                'password' => 'old-hash-value',
            ],
            'after' => [
                'email' => 'baru@kreasi.test',
                'password' => 'new-hash-value',
            ],
        ]);
        $otherLog = AuditLog::query()->create([
            'action' => 'employee.updated',
        ]);

        $this->actingAs($superAdmin);

        Livewire::test(ManageAuditLogs::class)
            ->assertCanSeeTableRecords([$matchingLog, $otherLog])
            ->filterTable('action', 'user.updated')
            ->assertCanSeeTableRecords([$matchingLog])
            ->assertCanNotSeeTableRecords([$otherLog]);

        $this->get(route('filament.admin.resources.audit-logs.view', ['record' => $matchingLog]))
            ->assertOk()
            ->assertSee('Aktor Audit')
            ->assertSee('lama@kreasi.test')
            ->assertSee('baru@kreasi.test')
            ->assertSee('password')
            ->assertDontSee('old-hash-value')
            ->assertDontSee('new-hash-value');
    }

    public function test_super_admin_can_filter_audit_logs_by_date_range(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->travelTo(CarbonImmutable::parse('2026-01-01 10:00:00'));
        $olderLog = AuditLog::query()->create(['action' => 'test.older']);

        $this->travelTo(CarbonImmutable::parse('2026-02-01 10:00:00'));
        $matchingLog = AuditLog::query()->create(['action' => 'test.matching']);

        $this->actingAs($superAdmin);

        Livewire::test(ManageAuditLogs::class)
            ->assertCanSeeTableRecords([$olderLog, $matchingLog])
            ->filterTable('created_at', [
                'from' => '2026-02-01',
                'until' => '2026-02-01',
            ])
            ->assertCanSeeTableRecords([$matchingLog])
            ->assertCanNotSeeTableRecords([$olderLog]);
    }
}
