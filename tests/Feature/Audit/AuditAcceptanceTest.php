<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Resources\Employees\Pages\EditEmployee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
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
}
