<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Modules\Identity\Events\UserChanged;

class UserObserver
{
    public function deleted(User $user): void
    {
        event(new UserChanged(
            userId: (int) $user->getKey(),
            action: 'deleted',
            before: $user->toArray(),
            after: null,
            actorUserId: Auth::id() ? (int) Auth::id() : null,
        ));
    }
}
