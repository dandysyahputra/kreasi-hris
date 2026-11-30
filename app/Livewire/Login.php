<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

final class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public function authenticate(): ?RedirectResponse
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            $this->addError('email', __('auth.failed'));

            return null;
        }

        session()->regenerate();
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return redirect()->to($user->redirectPath());
    }

    public function render()
    {
        return view('livewire.login');
    }
}
