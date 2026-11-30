<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Livewire\ForgotPassword;
use App\Livewire\Login;
use App\Livewire\ResetPassword as ResetPasswordComponent;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Modules\Identity\Enums\UserRole;
use Tests\TestCase;

final class PortalAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_portal_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_root_redirects_by_role(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Employee]))
            ->get('/')
            ->assertRedirect('/pengajuan');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/')
            ->assertRedirect('/admin');

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/')
            ->assertRedirect('/admin');
    }

    public function test_employee_can_log_in_through_portal(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect('/pengajuan');

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_and_super_admin_can_log_in_through_portal(): void
    {
        foreach ([UserRole::Admin, UserRole::SuperAdmin] as $role) {
            $user = User::factory()->create(['role' => $role]);

            Livewire::test(Login::class)
                ->set('email', $user->email)
                ->set('password', 'password')
                ->call('authenticate')
                ->assertRedirect('/admin');

            $this->assertAuthenticatedAs($user);
            $this->app['auth']->forgetGuards();
        }
    }

    public function test_invalid_credentials_do_not_authenticate(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'wrong-password')
            ->call('authenticate')
            ->assertHasErrors('email');

        $this->assertGuest();
    }

    public function test_employee_can_request_password_reset(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => UserRole::Employee]);

        Livewire::test(ForgotPassword::class)
            ->set('email', $user->email)
            ->call('sendResetLink')
            ->assertSet('status', __(PasswordBroker::RESET_LINK_SENT));

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_employee_can_reset_password(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        $token = Password::broker()->createToken($user);

        Livewire::withQueryParams(['email' => $user->email])
            ->test(ResetPasswordComponent::class, ['token' => $token])
            ->set('password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('resetPassword')
            ->assertRedirect('/pengajuan');

        $this->assertTrue(Hash::check('new-password', (string) $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
    }
}
