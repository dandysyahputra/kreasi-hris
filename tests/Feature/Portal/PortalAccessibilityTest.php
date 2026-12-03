<?php

declare(strict_types=1);

namespace Tests\Feature\Portal;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Tests\TestCase;

final class PortalAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_shell_has_a_skip_link_and_focusable_main_landmark(): void
    {
        $html = $this->portalHtml();

        $this->assertStringContainsString('href="#main-content"', $html);
        $this->assertStringContainsString('id="main-content"', $html);
        $this->assertStringContainsString('tabindex="-1"', $html);
        $this->assertStringContainsString('class="scroll-pt-20"', $html);
        $this->assertStringContainsString('Lewati ke konten utama', $html);
    }

    public function test_mobile_navigation_has_tap_targets_and_safe_area_padding(): void
    {
        $html = $this->portalHtml();

        $this->assertStringContainsString('id="portal-bottom-nav"', $html);
        $this->assertStringContainsString('pb-[env(safe-area-inset-bottom)]', $html);
        $this->assertStringContainsString('min-h-14', $html);
        $this->assertStringContainsString('min-w-11', $html);
        $this->assertStringContainsString('whitespace-nowrap', $html);
    }

    public function test_notification_bell_exposes_a_disclosure_with_escape_support(): void
    {
        $html = $this->portalHtml();

        $this->assertStringContainsString('aria-controls="notification-panel"', $html);
        $this->assertStringContainsString('x-bind:aria-expanded', $html);
        $this->assertStringContainsString('@keydown.escape.window', $html);
        $this->assertStringContainsString('id="notification-panel"', $html);
        $this->assertStringContainsString('fixed inset-x-4 top-20', $html);
        $this->assertStringContainsString('sm:w-80', $html);
        $this->assertStringNotContainsString('aria-haspopup="menu"', $html);
        $this->assertStringNotContainsString('role="menu"', $html);
    }

    public function test_portal_shell_exposes_live_loading_status(): void
    {
        $html = $this->portalHtml();

        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertStringContainsString('wire:loading.flex', $html);
        $this->assertStringContainsString('Memproses…', $html);
    }

    private function portalHtml(): string
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        Employee::factory()->for($user)->create();

        return $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->getContent();
    }
}
