<?php

declare(strict_types=1);

namespace Modules\Notification\Actions;

use Modules\Identity\Contracts\UserNotifierContract;
use Modules\Notification\DTOs\LeaveNotificationPayloadData;
use Modules\Notification\DTOs\LeaveNotificationRecipientData;
use Modules\Notification\Notifications\LeaveRequestNotification;

final class SendLeaveNotification
{
    public function __construct(private readonly UserNotifierContract $notifier) {}

    /**
     * @param  list<LeaveNotificationRecipientData>  $recipients
     */
    public function handle(array $recipients, LeaveNotificationPayloadData $payload): void
    {
        $userIds = array_values(array_unique(array_map(
            static fn (LeaveNotificationRecipientData $recipient): int => $recipient->userId,
            $recipients,
        )));

        if ($userIds === []) {
            return;
        }

        $this->notifier->notify($userIds, new LeaveRequestNotification($payload));
    }
}
