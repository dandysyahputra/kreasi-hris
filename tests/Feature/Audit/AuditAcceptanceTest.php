<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Resources\Employees\Pages\EditEmployee;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Models\AuditLog;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

final class AuditAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_r12_employee_creation_writes_audit_log(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(CreateEmployee::class)
            ->fillForm([
                'user_id' => $user->id,
                'join_date' => '2026-12-01',
                'approver_id' => null,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $employee = Employee::query()->where('user_id', $user->id)->firstOrFail();
        $audit = AuditLog::query()->where('action', 'employee.created')->firstOrFail();

        $this->assertSame($admin->id, $audit->getAttribute('actor_user_id'));
        $this->assertNull($audit->getAttribute('before'));
        $this->assertSame($employee->id, $audit->afterData()['id']);
        $this->assertTrue((bool) $audit->afterData()['is_active']);
    }

    public function test_r12_employee_update_audit_records_the_original_before_values(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = Employee::factory()->create(['is_active' => true]);

        $this->actingAs($admin);

        Livewire::test(EditEmployee::class, ['record' => $employee->getRouteKey()])
            ->fillForm([
                'user_id' => $employee->user_id,
                'join_date' => $employee->getAttribute('join_date')?->toDateString(),
                'approver_id' => null,
                'is_active' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $audit = AuditLog::query()->where('action', 'employee.updated')->firstOrFail();
        $before = $audit->beforeData();

        $this->assertSame($admin->id, $audit->getAttribute('actor_user_id'));
        $this->assertTrue((bool) $before['is_active']);
        $this->assertFalse((bool) $audit->afterData()['is_active']);
    }

    public function test_r12_leave_type_configuration_update_writes_audit_log(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $leaveType = LeaveType::factory()->create(['name' => 'Lama']);

        $this->actingAs($superAdmin);

        $leaveType->update(['name' => 'Baru']);

        $audit = AuditLog::query()->where('action', 'leave_type.updated')->firstOrFail();

        $this->assertSame($superAdmin->id, $audit->getAttribute('actor_user_id'));
        $this->assertSame('Lama', $audit->beforeData()['name']);
        $this->assertSame('Baru', $audit->afterData()['name']);
    }

    public function test_r12_user_creation_audit_targets_the_user_without_recording_its_password(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Karyawan Baru',
                'email' => 'baru@kreasi.test',
                'role' => UserRole::Employee->value,
                'password' => 'Password123!',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = User::query()->where('email', 'baru@kreasi.test')->firstOrFail();
        $audit = AuditLog::query()->where('action', 'user.created')->firstOrFail();

        $this->assertSame('user', $audit->getAttribute('auditable_type'));
        $this->assertSame($created->id, $audit->getAttribute('auditable_id'));
        $this->assertArrayNotHasKey('password', $audit->afterData());
        $this->assertTrue($audit->afterData()['password_changed']);
    }

    public function test_r12_user_update_audit_keeps_original_values_and_never_stores_password_hashes(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $target = User::factory()->create([
            'name' => 'Nama Lama',
            'password' => 'OldPassword123!',
            'remember_token' => 'active-session-token',
        ]);
        $oldPasswordHash = $target->getRawOriginal('password');

        $this->actingAs($superAdmin);

        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->fillForm([
                'name' => 'Nama Baru',
                'email' => $target->email,
                'role' => UserRole::Employee->value,
                'password' => 'NewPassword123!',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $audit = AuditLog::query()->where('action', 'user.updated')->firstOrFail();
        $auditData = json_encode([
            'before' => $audit->beforeData(),
            'after' => $audit->afterData(),
        ], JSON_THROW_ON_ERROR);

        $this->assertSame('user', $audit->getAttribute('auditable_type'));
        $this->assertSame($target->id, $audit->getAttribute('auditable_id'));
        $this->assertSame('Nama Lama', $audit->beforeData()['name']);
        $this->assertSame('Nama Baru', $audit->afterData()['name']);
        $this->assertTrue($audit->afterData()['password_changed']);
        $this->assertArrayNotHasKey('password', $audit->beforeData());
        $this->assertArrayNotHasKey('password', $audit->afterData());
        $this->assertStringNotContainsString($oldPasswordHash, $auditData);
        $this->assertStringNotContainsString('NewPassword123!', $auditData);
        $this->assertContains($target->fresh()->getRememberToken(), [null, '']);
    }

    public function test_r12_user_deletion_writes_an_audit_log_with_the_deleted_users_identity(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $target = User::factory()->create(['name' => 'Akun Dihapus']);

        $this->actingAs($superAdmin);

        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->callAction('delete');

        $audit = AuditLog::query()->where('action', 'user.deleted')->firstOrFail();

        $this->assertSame('user', $audit->getAttribute('auditable_type'));
        $this->assertSame($target->id, $audit->getAttribute('auditable_id'));
        $this->assertSame('Akun Dihapus', $audit->beforeData()['name']);
        $this->assertNull($audit->getAttribute('after'));
    }
}
