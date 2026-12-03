<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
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
            ->assertSee('Administrasi HR')
            ->assertSee('Akses cepat');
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

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')
            ->assertRedirect('/admin/login');

        $this->get('/admin/login')
            ->assertOk();
    }
}
