<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, Employee $employee): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, Employee $employee): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(User $user, Employee $employee): bool
    {
        return $this->role($user) === UserRole::SuperAdmin;
    }

    public function deleteAny(User $user): bool
    {
        return $this->role($user) === UserRole::SuperAdmin;
    }

    public function restore(User $user, Employee $employee): bool
    {
        return $this->role($user) === UserRole::SuperAdmin;
    }

    public function forceDelete(User $user, Employee $employee): bool
    {
        return false;
    }

    private function isAdmin(User $user): bool
    {
        return $this->role($user)?->isAdmin() ?? false;
    }

    private function role(User $user): ?UserRole
    {
        $role = $user->getAttribute('role');

        return $role instanceof UserRole ? $role : (is_string($role) ? UserRole::tryFrom($role) : null);
    }
}
