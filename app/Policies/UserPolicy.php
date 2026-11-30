<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Modules\Identity\Enums\UserRole;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, User $model): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, User $model): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(User $user, User $model): bool
    {
        if ($user->is($model)) {
            return false;
        }

        return $this->role($user) === UserRole::SuperAdmin;
    }

    public function deleteAny(User $user): bool
    {
        return $this->role($user) === UserRole::SuperAdmin;
    }

    public function restore(User $user, User $model): bool
    {
        return $this->role($user) === UserRole::SuperAdmin;
    }

    public function forceDelete(User $user, User $model): bool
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
