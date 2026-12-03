<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Models\User;
use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

final class AuthAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_r1_public_portal_has_no_self_registration_route(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->get('/register')->assertNotFound();
    }

    public function test_r1_admin_can_request_password_reset_from_admin_panel(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();

        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => $admin->email])
            ->call('request');

        Notification::assertSentTo($admin, ResetPasswordNotification::class);
    }

    public function test_r1_super_admin_can_reset_password_from_admin_panel(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $token = Password::broker()->createToken($superAdmin);

        Livewire::test(ResetPassword::class, [
            'email' => $superAdmin->email,
            'token' => $token,
        ])
            ->fillForm([
                'password' => 'New-password-123!',
                'passwordConfirmation' => 'New-password-123!',
            ])
            ->call('resetPassword');

        $this->assertTrue(Hash::check('New-password-123!', (string) $superAdmin->fresh()->password));
    }
}
