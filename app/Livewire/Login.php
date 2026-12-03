<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::guest')]
final class Login extends Component
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function authenticate(): ?RedirectResponse
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $this->addError('email', 'Terlalu banyak percobaan masuk. Coba lagi dalam '.RateLimiter::availableIn($throttleKey).' detik.');

            return null;
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            $this->addError('email', 'Email atau kata sandi salah.');

            return null;
        }

        $user = Auth::user();

        if (! $user instanceof User) {
            Auth::logout();

            return null;
        }

        if (! $this->isActive($user)) {
            Auth::logout();
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            $this->addError('email', 'Akun tidak aktif. Hubungi HR.');

            return null;
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();

        return redirect()->intended($user->redirectPath());
    }

    public function render()
    {
        return view('livewire.login');
    }

    private function throttleKey(): string
    {
        return 'portal-login:'.Str::lower($this->email).'|'.request()->ip();
    }

    private function isActive(User $user): bool
    {
        $user->loadMissing('employee');
        $employee = $user->employee;

        if ($employee === null) {
            return true;
        }

        return (bool) $employee->getAttribute('is_active');
    }
}
