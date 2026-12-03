<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;

class UserPolicy
{
    public function __construct(private readonly LeaveRequestContract $leaveRequests) {}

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
        if ($this->role($user) === UserRole::SuperAdmin) {
            return true;
        }

        if ($this->role($user) === UserRole::Admin) {
            return $this->role($model) === UserRole::Employee;
        }

        return false;
    }

    public function delete(User $user, User $model): bool
    {
        if ($user->is($model)) {
            return false;
        }

        if ($this->role($user) !== UserRole::SuperAdmin) {
            return false;
        }

        if ($this->role($model) === UserRole::SuperAdmin) {
            $remainingSuperAdmins = User::query()
                ->where('role', UserRole::SuperAdmin->value)
                ->whereKeyNot($model->getKey())
                ->count();

            if ($remainingSuperAdmins === 0) {
                return false;
            }
        }

        $model->loadMissing('employee');
        $employeeId = $model->employee?->getKey();

        if ($employeeId !== null && $this->leaveRequests->hasHistoryForEmployee((int) $employeeId)) {
            return false;
        }

        return true;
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
