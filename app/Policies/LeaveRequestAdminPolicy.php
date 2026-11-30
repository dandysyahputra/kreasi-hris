<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Modules\Leave\Models\LeaveRequest;

final class LeaveRequestAdminPolicy
{
    public function viewAny(User $user): bool
    {
        return filament()->getCurrentPanel() !== null && $user->canAccessPanel(filament()->getCurrentPanel());
    }

    public function view(User $user, LeaveRequest $request): bool
    {
        return filament()->getCurrentPanel() !== null && $user->canAccessPanel(filament()->getCurrentPanel());
    }
}
