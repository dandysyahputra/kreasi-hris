<?php

declare(strict_types=1);

namespace Modules\Notification\Listeners;

use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Leave\Events\LeaveRequestApproved;
use Modules\Notification\Actions\BuildLeaveNotificationPayload;
use Modules\Notification\Actions\SendLeaveNotification;
use Modules\Notification\Contracts\LeaveNotificationRecipientResolverContract;

final class SendLeaveApprovedNotification implements ShouldQueueAfterCommit
{
    use InteractsWithQueue;

    public function __construct(
        private readonly LeaveNotificationRecipientResolverContract $recipients,
        private readonly BuildLeaveNotificationPayload $payloads,
        private readonly SendLeaveNotification $sender,
    ) {}

    public function handle(LeaveRequestApproved $event): void
    {
        $payload = $this->payloads->handle(
            $event->data,
            'Pengajuan cuti disetujui',
            'Pengajuan Anda telah disetujui:',
        );

        if ($payload === null) {
            return;
        }

        $this->sender->handle($this->recipients->recipientsForDecision($event->data), $payload);
    }
}
