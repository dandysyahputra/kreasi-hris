<?php

declare(strict_types=1);

namespace App\Livewire;

use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::guest')]
final class ForgotPassword extends Component
{
    public string $email = '';

    public ?string $status = null;

    public function sendResetLink(): void
    {
        $this->validate(['email' => ['required', 'email']]);

        $status = Password::broker()->sendResetLink(['email' => $this->email]);

        if ($status === PasswordBroker::RESET_LINK_SENT) {
            $this->status = __($status);

            return;
        }

        $this->addError('email', __($status));
    }

    public function render()
    {
        return view('livewire.forgot-password');
    }
}
