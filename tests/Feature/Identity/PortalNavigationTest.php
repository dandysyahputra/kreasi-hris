<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Livewire\PortalNavigation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Models\LeaveRequest;
use Tests\TestCase;

final class PortalNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_admin_and_approval_links(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(PortalNavigation::class)
            ->assertSee('Panel Admin')
            ->assertSee('Persetujuan')
            ->assertSee('Akun');
    }

    public function test_employee_without_direct_reports_does_not_see_approval_link(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        Employee::factory()->for($user)->create();

        Livewire::actingAs($user)
            ->test(PortalNavigation::class)
            ->assertDontSee('Panel Admin')
            ->assertDontSee('Persetujuan')
            ->assertSee('Ajukan')
            ->assertSee('Akun');
    }

    public function test_employee_with_direct_reports_sees_approval_link(): void
    {
        $approverUser = User::factory()->create(['role' => UserRole::Employee]);
        $approver = Employee::factory()->for($approverUser)->create();
        $reportUser = User::factory()->create(['role' => UserRole::Employee]);
        Employee::factory()->for($reportUser)->create(['approver_id' => $approver->id]);

        Livewire::actingAs($approverUser)
            ->test(PortalNavigation::class)
            ->assertSee('Persetujuan')
            ->assertDontSee('Panel Admin');
    }

    public function test_sidebar_shows_user_name_role_and_logout_form(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee, 'name' => 'Rina Karyawan']);
        Employee::factory()->for($user)->create();

        $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Rina Karyawan')
            ->assertSee('Karyawan')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('Keluar');
    }

    public function test_shell_renders_desktop_sidebar_and_mobile_bottom_nav(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        Employee::factory()->for($user)->create();

        $html = $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->getContent();

        expect($html)
            ->toMatch('/id="portal-sidebar"[^>]*class="[^"]*hidden[^"]*lg:flex/')
            ->toMatch('/id="portal-bottom-nav"[^>]*class="[^"]*lg:hidden/');
    }

    public function test_notification_bell_is_rendered_once_and_polls_every_30_seconds(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        Employee::factory()->for($user)->create();

        $html = $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->getContent();

        expect(substr_count($html, 'wire:poll.30s'))->toBe(1)
            ->and(substr_count($html, 'aria-label="Notifikasi"'))->toBe(1);
    }

    public function test_active_navigation_item_uses_aria_current(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        Employee::factory()->for($user)->create();

        $html = $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->getContent();

        expect(substr_count($html, 'aria-current="page"'))->toBe(2);
    }

    public function test_all_portal_pages_render_with_the_shell(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        $employee = Employee::factory()->for($user)->create();
        $leaveRequest = LeaveRequest::factory()->create(['employee_id' => $employee->id]);

        $urls = [
            route('portal.dashboard'),
            route('leave-requests.create'),
            route('leave-requests.form'),
            route('leave-requests.index'),
            route('leave-requests.show', $leaveRequest),
            route('approvals.inbox'),
            route('account.show'),
        ];

        foreach ($urls as $url) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('id="portal-sidebar"', false)
                ->assertSee('id="portal-bottom-nav"', false)
                ->assertSee('aria-label="Navigasi utama"', false)
                ->assertSee('aria-label="Navigasi portal"', false)
                ->assertSee('wire:poll.30s', false);
        }
    }
}
