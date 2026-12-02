<?php

declare(strict_types=1);

namespace Modules\Notification\Listeners;

use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Leave\Events\LeaveRequestRejected;
use Modules\Notification\Actions\BuildLeaveNotificationPayload;
use Modules\Notification\Actions\SendLeaveNotification;
use Modules\Notification\Contracts\LeaveNotificationRecipientResolverContract;

final class SendLeaveRejectedNotification implements ShouldQueueAfterCommit
{
    use InteractsWithQueue;

    public function __construct(
        private readonly LeaveNotificationRecipientResolverContract $recipients,
        private readonly BuildLeaveNotificationPayload $payloads,
        private readonly SendLeaveNotification $sender,
    ) {}

    public function handle(LeaveRequestRejected $event): void
    {
        $payload = $this->payloads->handle(
            $event->data,
            'Pengajuan cuti ditolak',
            'Pengajuan Anda ditolak:',
        );

        if ($payload === null) {
            return;
        }

        $this->sender->handle($this->recipients->recipientsForDecision($event->data), $payload);
    }
}
