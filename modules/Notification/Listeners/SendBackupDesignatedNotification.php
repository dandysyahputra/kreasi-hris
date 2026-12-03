<?php

declare(strict_types=1);

namespace Modules\Notification\Listeners;

use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Leave\Events\LeaveBackupDesignated;
use Modules\Notification\Actions\BuildLeaveNotificationPayload;
use Modules\Notification\Actions\SendLeaveNotification;
use Modules\Notification\DTOs\LeaveNotificationRecipientData;

final class SendBackupDesignatedNotification implements ShouldQueueAfterCommit
{
    use InteractsWithQueue;

    public function __construct(
        private readonly LeaveRequestContract $requests,
        private readonly EmployeeContract $employees,
        private readonly BuildLeaveNotificationPayload $payloads,
        private readonly SendLeaveNotification $sender,
    ) {}

    public function handle(LeaveBackupDesignated $event): void
    {
        if ($event->backupEmployeeId === null) {
            return;
        }

        $request = $this->requests->find($event->data->requestId);

        if ($request === null) {
            return;
        }

        $backup = $this->employees->findById($event->backupEmployeeId);

        if ($backup === null || ! $backup->isActive) {
            return;
        }

        $payload = $this->payloads->handle(
            new LeaveRequestEventData(
                requestId: $request->id,
                employeeId: $request->employeeId,
                leaveTypeId: $request->leaveTypeId,
                status: $request->status,
                decisionId: null,
                actorUserId: $event->data->actorUserId,
            ),
            'Penugasan Pengganti Cuti',
            'Anda ditetapkan sebagai pengganti untuk pengajuan cuti.',
        );

        if ($payload === null) {
            return;
        }

        $this->sender->handle([
            new LeaveNotificationRecipientData(
                userId: $backup->userId,
                email: $backup->email,
                name: $backup->name,
            ),
        ], $payload);
    }
}
