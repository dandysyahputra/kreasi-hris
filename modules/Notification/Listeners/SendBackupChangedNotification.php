<?php

declare(strict_types=1);

namespace Modules\Notification\Listeners;

use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Leave\Events\LeaveBackupChanged;
use Modules\Notification\Actions\BuildLeaveNotificationPayload;
use Modules\Notification\Actions\SendLeaveNotification;
use Modules\Notification\DTOs\LeaveNotificationRecipientData;

final class SendBackupChangedNotification implements ShouldQueueAfterCommit
{
    use InteractsWithQueue;

    public function __construct(
        private readonly LeaveRequestContract $requests,
        private readonly EmployeeContract $employees,
        private readonly BuildLeaveNotificationPayload $payloads,
        private readonly SendLeaveNotification $sender,
    ) {}

    public function handle(LeaveBackupChanged $event): void
    {
        $request = $this->requests->find($event->data->requestId);

        if ($request === null) {
            return;
        }

        $requester = $this->employees->findById($request->employeeId);

        if ($requester === null) {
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
            'Pengganti Cuti Diubah',
            'Pengganti untuk pengajuan cuti Anda telah diubah.',
        );

        if ($payload === null) {
            return;
        }

        // Notify requester
        $this->sender->handle([
            new LeaveNotificationRecipientData(
                userId: $requester->userId,
                email: $requester->email,
                name: $requester->name,
            ),
        ], $payload);

        // Notify old backup
        if ($event->oldBackupEmployeeId !== null) {
            $oldBackup = $this->employees->findById($event->oldBackupEmployeeId);

            if ($oldBackup !== null && $oldBackup->isActive) {
                $this->sender->handle([
                    new LeaveNotificationRecipientData(
                        userId: $oldBackup->userId,
                        email: $oldBackup->email,
                        name: $oldBackup->name,
                    ),
                ], $payload);
            }
        }

        // Notify new backup
        if ($event->newBackupEmployeeId !== null) {
            $newBackup = $this->employees->findById($event->newBackupEmployeeId);

            if ($newBackup !== null && $newBackup->isActive) {
                $this->sender->handle([
                    new LeaveNotificationRecipientData(
                        userId: $newBackup->userId,
                        email: $newBackup->email,
                        name: $newBackup->name,
                    ),
                ], $payload);
            }
        }

        // Notify approver
        $approver = $this->employees->findById($requester->approverId);

        if ($approver !== null && $approver->isActive && $approver->id !== $requester->id && $approver->userId !== $requester->userId) {
            $this->sender->handle([
                new LeaveNotificationRecipientData(
                    userId: $approver->userId,
                    email: $approver->email,
                    name: $approver->name,
                ),
            ], $payload);
        }
    }
}
