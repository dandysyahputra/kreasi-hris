<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Models\Holiday;

class HolidayPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, Holiday $holiday): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, Holiday $holiday): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(User $user, Holiday $holiday): bool
    {
        return $this->isAdmin($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        $role = $user->getAttribute('role');
        $role = $role instanceof UserRole ? $role : (is_string($role) ? UserRole::tryFrom($role) : null);

        return $role?->isAdmin() ?? false;
    }
}
