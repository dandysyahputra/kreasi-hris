<?php

declare(strict_types=1);

namespace Modules\Identity\Contracts;

use Illuminate\Notifications\Notification;

interface UserNotifierContract
{
    /**
     * @param  list<int>  $userIds
     */
    public function notify(array $userIds, Notification $notification): void;
}
