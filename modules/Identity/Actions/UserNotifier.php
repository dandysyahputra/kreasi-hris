<?php

declare(strict_types=1);

namespace Modules\Identity\Actions;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Modules\Identity\Contracts\UserNotifierContract;

final class UserNotifier implements UserNotifierContract
{
    /**
     * @param  list<int>  $userIds
     */
    public function notify(array $userIds, Notification $notification): void
    {
        $ids = array_values(array_unique(array_filter($userIds, static fn (int $id): bool => $id > 0)));

        if ($ids === []) {
            return;
        }

        $users = User::query()
            ->whereIn('id', $ids)
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        NotificationFacade::send($users, $notification);
    }
}
