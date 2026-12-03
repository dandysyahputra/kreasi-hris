<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;

#[Fillable(['name', 'email', 'password', 'role', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() !== 'admin') {
            return false;
        }

        $rawRole = $this->getAttribute('role');
        $role = $rawRole instanceof UserRole ? $rawRole : (is_string($rawRole) ? UserRole::tryFrom($rawRole) : null);

        if (! $role?->isAdmin()) {
            return false;
        }

        if ($role === UserRole::SuperAdmin) {
            return true;
        }

        $this->loadMissing('employee');
        $employee = $this->employee;

        return $employee === null || (bool) $employee->getAttribute('is_active');
    }

    public function isAdmin(): bool
    {
        $rawRole = $this->getAttribute('role');
        $role = $rawRole instanceof UserRole
            ? $rawRole
            : (is_string($rawRole) ? UserRole::tryFrom($rawRole) : null);

        return $role?->isAdmin() ?? false;
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function redirectPath(): string
    {
        $rawRole = $this->getAttribute('role');
        $role = $rawRole instanceof UserRole
            ? $rawRole
            : (is_string($rawRole) ? UserRole::tryFrom($rawRole) : null);

        return $role === UserRole::Employee ? route('portal.dashboard', absolute: false) : '/admin';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }
}
