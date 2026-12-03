<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('lets a guest reset a password through the portal and sign out', function (): void {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'browser.reset@example.test',
        'password' => 'password',
    ]);

    $page = visit('/forgot-password');

    $page->fill('#email', $user->email)
        ->click('Kirim Tautan')
        ->assertSee('Atur Ulang Kata Sandi');

    $resetToken = null;

    Notification::assertSentTo(
        $user,
        ResetPasswordNotification::class,
        function (ResetPasswordNotification $notification) use (&$resetToken): bool {
            $resetToken = $notification->token;

            return true;
        },
    );

    expect($resetToken)->toBeString();

    $page->navigate(route('password.reset', [
        'token' => $resetToken,
        'email' => $user->email,
    ]))
        ->fill('#password', 'New-password-123!')
        ->fill('#password_confirmation', 'New-password-123!')
        ->click('Simpan Kata Sandi')
        ->assertUrlIs('/beranda')
        ->assertSee('Beranda');

    expect(Hash::check('New-password-123!', (string) $user->fresh()->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);

    $page->navigate('/akun')
        ->click('Keluar')
        ->assertUrlIs('/login');

    $this->assertGuest();
});
