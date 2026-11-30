<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Models\LeaveEntitlementRule;

class LeaveEntitlementRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, LeaveEntitlementRule $rule): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->role($user) === UserRole::SuperAdmin;
    }

    public function update(User $user, LeaveEntitlementRule $rule): bool
    {
        return $this->role($user) === UserRole::SuperAdmin;
    }

    public function delete(User $user, LeaveEntitlementRule $rule): bool
    {
        return $this->role($user) === UserRole::SuperAdmin;
    }

    public function deleteAny(User $user): bool
    {
        return $this->role($user) === UserRole::SuperAdmin;
    }

    public function restore(User $user, LeaveEntitlementRule $rule): bool
    {
        return $this->role($user) === UserRole::SuperAdmin;
    }

    public function forceDelete(User $user, LeaveEntitlementRule $rule): bool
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
