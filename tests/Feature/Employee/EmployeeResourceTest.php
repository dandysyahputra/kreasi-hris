<?php

declare(strict_types=1);

namespace Tests\Feature\Employee;

use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Resources\Employees\Pages\EditEmployee;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Tests\TestCase;

class EmployeeResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_employees(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = Employee::factory()->create();

        $this->actingAs($admin);

        Livewire::test(ListEmployees::class)
            ->assertCanSeeTableRecords([$employee]);
    }

    public function test_employee_cannot_access_employee_resource(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get('/admin/employees')->assertForbidden();
    }

    public function test_admin_can_create_employee(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['name' => 'Budi']);
        $approverUser = User::factory()->create(['name' => 'Atasan']);
        $approver = Employee::factory()->create(['user_id' => $approverUser->id]);

        $this->actingAs($admin);

        Livewire::test(CreateEmployee::class)
            ->fillForm([
                'user_id' => $user->id,
                'join_date' => '2026-11-01',
                'approver_id' => $approver->id,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('employees', [
            'user_id' => $user->id,
            'approver_id' => $approver->id,
            'is_active' => true,
        ]);
    }

    public function test_employee_creation_form_prefills_user_from_query_parameter(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin);

        Livewire::withQueryParams(['user_id' => $user->id])
            ->test(CreateEmployee::class)
            ->fillForm([
                'join_date' => '2026-11-01',
                'approver_id' => null,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('employees', [
            'user_id' => $user->id,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_employee(): void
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

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'is_active' => false,
        ]);
    }

    public function test_user_cannot_be_assigned_twice(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        Employee::factory()->create(['user_id' => $user->id]);

        $this->actingAs($admin);

        Livewire::test(CreateEmployee::class)
            ->fillForm([
                'user_id' => $user->id,
                'join_date' => '2026-11-01',
                'approver_id' => null,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['user_id']);
    }
}
