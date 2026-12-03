<?php

declare(strict_types=1);

namespace Modules\Notification\Contracts;

use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Notification\DTOs\LeaveNotificationRecipientData;

interface SendLeaveBackupReminderContract
{
    public function send(
        LeaveRequestEventData $event,
        LeaveNotificationRecipientData $recipient,
    ): bool;
}
