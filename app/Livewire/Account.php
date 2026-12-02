<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Modules\Employee\Contracts\EmployeeContract;

final class Account extends Component
{
    public ?string $name = null;

    public ?string $email = null;

    public ?string $joinDate = null;

    public ?string $approverName = null;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?string $status = null;

    public function mount(EmployeeContract $employees): void
    {
        $user = Auth::user();

        abort_if(! $user instanceof User, 403);

        $employee = $employees->findByUserId($user->id);
        $approver = $employee?->approverId !== null
            ? $employees->findById($employee->approverId)
            : null;

        $this->name = $employee === null ? $user->name : $employee->name;
        $this->email = $employee === null ? $user->email : $employee->email;
        $this->joinDate = $employee === null ? null : CarbonImmutable::parse($employee->joinDate)->format('d/m/Y');
        $this->approverName = $approver === null ? 'Belum ditentukan' : $approver->name;
    }

    public function changePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        $user = Auth::user();

        abort_if(! $user instanceof User, 403);

        $user->forceFill(['password' => $this->password])->save();
        session()->regenerate();

        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->status = 'Kata sandi berhasil diperbarui.';
    }

    public function render()
    {
        return view('livewire.account');
    }
}
