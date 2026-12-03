<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Database\Seeders\LeaveTypeSeeder;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

final class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_access_admin_panel_dashboard(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Ringkasan perusahaan')
            ->assertSee('Aksi cepat')
            ->assertSee('Aktivitas terbaru');
    }

    public function test_admin_dashboard_shows_latest_company_request(): void
    {
        $this->seed(LeaveTypeSeeder::class);

        $admin = User::factory()->superAdmin()->create();
        $employeeUser = User::factory()->create(['name' => 'Karyawan Dashboard']);
        $employee = Employee::factory()->for($employeeUser)->create();
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();

        LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted->value,
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Karyawan Dashboard')
            ->assertSee($leaveType->name)
            ->assertSee('Diajukan');
    }

    public function test_admin_panel_user_menu_links_to_the_employee_portal(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Buka Portal Karyawan')
            ->assertSee('href="'.route('portal.dashboard').'"', false);
    }

    public function test_admin_can_access_admin_panel_dashboard(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk();
    }

    public function test_admin_can_access_panel_without_lazy_loading_employee(): void
    {
        $user = User::factory()->admin()->create();
        Employee::factory()->for($user)->create();
        $user->preventsLazyLoading = true;

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk();
    }

    public function test_employee_cannot_access_admin_panel_dashboard(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_admin_cannot_access_admin_panel_when_employee_is_inactive(): void
    {
        $user = User::factory()->admin()->create();
        Employee::factory()->for($user)->inactive()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_super_admin_can_access_admin_panel_without_employee(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk();
    }

    public function test_logout_form_is_rendered_in_sidebar_footer(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('action="'.route('filament.admin.auth.logout').'"', false)
            ->assertSee('Keluar');
    }

    public function test_guest_uses_the_shared_login_form_for_admin_panel_access(): void
    {
        $this->get('/admin')
            ->assertRedirect('/admin/login');

        $this->get(route('filament.admin.auth.login'))
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk');
    }
}
