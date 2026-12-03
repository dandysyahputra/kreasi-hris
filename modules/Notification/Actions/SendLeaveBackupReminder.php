<?php

declare(strict_types=1);

namespace Modules\Notification\Actions;

use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Notification\Contracts\SendLeaveBackupReminderContract;
use Modules\Notification\DTOs\LeaveNotificationRecipientData;

final class SendLeaveBackupReminder implements SendLeaveBackupReminderContract
{
    public function __construct(
        private readonly BuildLeaveNotificationPayload $payloads,
        private readonly SendLeaveNotification $sender,
    ) {}

    public function send(
        LeaveRequestEventData $event,
        LeaveNotificationRecipientData $recipient,
    ): bool {
        $payload = $this->payloads->handle(
            $event,
            'Pengingat Pengganti Cuti',
            'Anda ditetapkan sebagai pengganti untuk pengajuan yang dimulai besok.',
        );

        if ($payload === null) {
            return false;
        }

        $this->sender->handle([$recipient], $payload);

        return true;
    }
}
