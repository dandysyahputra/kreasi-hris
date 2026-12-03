<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_users(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['name' => 'Budi Karyawan']);

        $this->actingAs($admin);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$user]);
    }

    public function test_employee_cannot_access_user_resource(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee);

        $this->get('/admin/users')->assertForbidden();
    }

    public function test_admin_can_create_user_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $component = Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Sinta HR',
                'email' => 'sinta@kreasi.test',
                'role' => UserRole::Employee->value,
                'password' => 'Password123!',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'name' => 'Sinta HR',
            'email' => 'sinta@kreasi.test',
            'role' => UserRole::Employee->value,
        ]);

        $created = User::query()->where('email', 'sinta@kreasi.test')->firstOrFail();
        $component->assertRedirect(EmployeeResource::getUrl('create', ['user_id' => $created->id]));
        $this->assertDatabaseMissing('employees', ['user_id' => $created->id]);
        $this->assertTrue(Hash::check('Password123!', $created->password));
        $this->assertNotNull($created->email_verified_at);
    }

    public function test_admin_cannot_create_user_with_duplicate_email(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['email' => 'duplikat@kreasi.test']);

        $this->actingAs($admin);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Duplikat',
                'email' => 'duplikat@kreasi.test',
                'role' => UserRole::Employee->value,
                'password' => 'Password123!',
            ])
            ->call('create')
            ->assertHasFormErrors(['email']);
    }

    public function test_admin_can_update_user_role(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create(['role' => UserRole::Employee]);

        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->fillForm([
                'name' => $target->name,
                'email' => $target->email,
                'role' => UserRole::Employee->value,
                'password' => '',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'role' => UserRole::Employee->value,
        ]);
    }

    public function test_super_admin_password_reset_revokes_remember_token(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $target = User::factory()->create([
            'role' => UserRole::Employee,
            'remember_token' => 'existing-token',
        ]);

        $this->actingAs($superAdmin);

        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->fillForm([
                'name' => $target->name,
                'email' => $target->email,
                'role' => UserRole::Employee->value,
                'password' => 'Reset-password-123!',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('Reset-password-123!', (string) $target->fresh()->password));
        $this->assertNull($target->fresh()->getRawOriginal('remember_token'));
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $this->assertFalse(Gate::forUser($admin)->allows('delete', $admin));
        $this->get(route('filament.admin.resources.users.edit', ['record' => $admin]))->assertForbidden();
    }

    public function test_admin_cannot_delete_other_user(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->assertActionHidden('delete');
    }

    public function test_super_admin_can_delete_other_user(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $target = User::factory()->create();

        $this->actingAs($superAdmin);

        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->callAction('delete');

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_super_admin_can_check_delete_permission_without_lazy_loading_employee(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $target = User::factory()->create();
        Employee::factory()->for($target)->create();
        $target->preventsLazyLoading = true;

        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $target));
    }

    public function test_super_admin_cannot_delete_self(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        Livewire::test(EditUser::class, ['record' => $superAdmin->getRouteKey()])
            ->assertActionHidden('delete');
    }

    public function test_admin_cannot_create_admin_or_super_admin_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        foreach ([UserRole::Admin->value, UserRole::SuperAdmin->value] as $restrictedRole) {
            Livewire::test(CreateUser::class)
                ->fillForm([
                    'name' => 'Escalate Attempt',
                    'email' => "escalate-{$restrictedRole}@kreasi.test",
                    'role' => $restrictedRole,
                    'password' => 'Password123!',
                ])
                ->call('create')
                ->assertHasFormErrors(['role']);

            $this->assertDatabaseMissing('users', [
                'email' => "escalate-{$restrictedRole}@kreasi.test",
            ]);
        }
    }

    public function test_admin_cannot_edit_admin_or_super_admin_account(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($admin);

        $this->assertFalse(Gate::forUser($admin)->allows('update', $otherAdmin));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $superAdmin));

        $this->get(route('filament.admin.resources.users.edit', ['record' => $otherAdmin]))->assertForbidden();
        $this->get(route('filament.admin.resources.users.edit', ['record' => $superAdmin]))->assertForbidden();
    }

    public function test_admin_cannot_escalate_employee_to_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create(['role' => UserRole::Employee]);

        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $employee->getRouteKey()])
            ->fillForm([
                'name' => $employee->name,
                'email' => $employee->email,
                'role' => UserRole::Admin->value,
                'password' => '',
            ])
            ->call('save')
            ->assertHasFormErrors(['role']);

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'role' => UserRole::Employee->value,
        ]);
    }

    public function test_super_admin_can_create_and_update_admin_account(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        $component = Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Admin Baru',
                'email' => 'adminbaru@kreasi.test',
                'role' => UserRole::Admin->value,
                'password' => 'Password123!',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $component->assertRedirect(UserResource::getUrl('index'));

        $created = User::query()->where('email', 'adminbaru@kreasi.test')->firstOrFail();
        $this->assertSame(UserRole::Admin, $created->role);

        Livewire::test(EditUser::class, ['record' => $created->getRouteKey()])
            ->fillForm([
                'name' => 'Admin Diubah',
                'email' => $created->email,
                'role' => UserRole::SuperAdmin->value,
                'password' => '',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'id' => $created->id,
            'name' => 'Admin Diubah',
            'role' => UserRole::SuperAdmin->value,
        ]);
    }

    public function test_super_admin_cannot_demote_last_super_admin(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        Livewire::test(EditUser::class, ['record' => $superAdmin->getRouteKey()])
            ->fillForm([
                'name' => $superAdmin->name,
                'email' => $superAdmin->email,
                'role' => UserRole::Admin->value,
                'password' => '',
            ])
            ->call('save')
            ->assertHasFormErrors(['role']);

        $this->assertDatabaseHas('users', [
            'id' => $superAdmin->id,
            'role' => UserRole::SuperAdmin->value,
        ]);
    }

    public function test_employee_cannot_be_deleted_via_policy(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $employee = Employee::factory()->create();

        $this->assertFalse(Gate::forUser($superAdmin)->allows('delete', $employee));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('deleteAny', Employee::class));
    }

    public function test_super_admin_cannot_delete_users_with_leave_request_or_balance_history(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $requestEmployee = Employee::factory()->create();
        $ledgerEmployee = Employee::factory()->create();
        $noHistoryEmployee = Employee::factory()->create();

        LeaveRequest::factory()->create([
            'employee_id' => $requestEmployee->id,
        ]);
        LeaveBalanceEntry::factory()->create([
            'employee_id' => $ledgerEmployee->id,
            'leave_type_id' => LeaveType::factory()->create()->id,
            'entry_type' => LeaveBalanceEntryType::Accrual,
        ]);

        $this->assertFalse(Gate::forUser($superAdmin)->allows('delete', $requestEmployee->user));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('delete', $ledgerEmployee->user));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $noHistoryEmployee->user));
    }
}
