<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Modules\Leave\Contracts\RecordAuditLogContract;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::guest')]
final class ResetPassword extends Component
{
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request('email', '');
    }

    public function resetPassword(RecordAuditLogContract $auditLog): ?RedirectResponse
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', PasswordRule::defaults(), 'confirmed'],
        ]);

        $status = Password::broker()->reset([
            'email' => $this->email,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
            'token' => $this->token,
        ], function (User $user, string $password) use ($auditLog): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => null,
            ])->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->getKey())
                    ->delete();
            }

            $auditLog->record(
                action: 'identity.password.reset',
                auditable: $user,
                before: ['password_changed' => false],
                after: ['password_changed' => true],
                actorUserId: (int) $user->getKey(),
            );
            Auth::login($user);
            session()->regenerate();
        });

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            $this->addError('email', __($status));

            return null;
        }

        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return redirect()->to($user->redirectPath());
    }

    public function render()
    {
        return view('livewire.reset-password');
    }
}
