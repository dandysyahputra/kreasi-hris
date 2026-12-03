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
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Tests\TestCase;

final class PortalAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_one_shared_sign_in_entry_point(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Masuk HRIS')
            ->assertSee('href="'.route('login').'"', false)
            ->assertDontSee('Masuk Portal Karyawan')
            ->assertDontSee('Masuk Panel Admin')
            ->assertDontSee(route('filament.admin.auth.login'), false)
            ->assertDontSee('type="password"', false)
            ->assertDontSee('Daftar')
            ->assertDontSee('Registrasi')
            ->assertDontSee('Navigasi portal');
    }

    public function test_auth_pages_use_guest_layout(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Navigasi portal')
            ->assertDontSee('Keluar');

        $this->get(route('password.request'))
            ->assertOk()
            ->assertDontSee('Navigasi portal')
            ->assertDontSee('Keluar');

        $user = User::factory()->create(['role' => UserRole::Employee]);
        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token]))
            ->assertOk()
            ->assertDontSee('Navigasi portal')
            ->assertDontSee('Keluar');
    }

    public function test_portal_login_has_an_accessible_password_visibility_toggle(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('id="password"', false)
            ->assertSee('type="password"', false)
            ->assertSee('x-bind:type="passwordVisible ? \'text\' : \'password\'"', false)
            ->assertSee('type="button"', false)
            ->assertSee('x-on:click="passwordVisible = !passwordVisible"', false)
            ->assertSee('Tampilkan kata sandi', false)
            ->assertSee('Sembunyikan kata sandi', false);
    }

    public function test_employee_can_open_beranda(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Employee]))
            ->get('/beranda')
            ->assertOk()
            ->assertSee('Beranda');
    }

    public function test_admin_and_super_admin_are_redirected_from_beranda_to_admin_panel(): void
    {
        foreach ([UserRole::Admin, UserRole::SuperAdmin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/beranda')
                ->assertRedirect('/admin');

            $this->app['auth']->forgetGuards();
        }
    }

    public function test_root_redirects_by_role(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Employee]))
            ->get('/')
            ->assertRedirect('/beranda');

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
            ->assertRedirect('/beranda');

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_and_super_admin_can_log_in_through_the_shared_form(): void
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

    public function test_login_supports_intended_url(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);

        $this->get('/pengajuan')->assertRedirect(route('login'));

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect('/pengajuan');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_remembers_user_when_requested(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        $user->forceFill(['remember_token' => null])->save();

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->set('remember', true)
            ->call('authenticate')
            ->assertRedirect('/beranda');

        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_inactive_employee_cannot_log_in(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        Employee::factory()->for($user)->inactive()->create();

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('authenticate')
            ->assertHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        $key = 'portal-login:'.Str::lower($user->email).'|127.0.0.1';
        RateLimiter::clear($key);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            Livewire::test(Login::class)
                ->set('email', $user->email)
                ->set('password', 'wrong-password')
                ->call('authenticate')
                ->assertHasErrors('email');
        }

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('authenticate')
            ->assertHasErrors('email');

        $this->assertGuest();
        RateLimiter::clear($key);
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

    public function test_employee_reset_password_requires_twelve_characters(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        $token = Password::broker()->createToken($user);

        Livewire::withQueryParams(['email' => $user->email])
            ->test(ResetPasswordComponent::class, ['token' => $token])
            ->set('password', 'short')
            ->set('password_confirmation', 'short')
            ->call('resetPassword')
            ->assertHasErrors('password');

        $this->assertTrue(Hash::check('password', (string) $user->fresh()->password));
    }

    public function test_employee_can_reset_password(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        $token = Password::broker()->createToken($user);

        Livewire::withQueryParams(['email' => $user->email])
            ->test(ResetPasswordComponent::class, ['token' => $token])
            ->set('password', 'New-password-123')
            ->set('password_confirmation', 'New-password-123')
            ->call('resetPassword')
            ->assertRedirect('/beranda');

        $this->assertTrue(Hash::check('New-password-123', (string) $user->fresh()->password));
        $this->assertNull($user->fresh()->getRawOriginal('remember_token'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'identity.password.reset',
            'actor_user_id' => $user->id,
        ]);
        $this->assertAuthenticatedAs($user);
    }
}
