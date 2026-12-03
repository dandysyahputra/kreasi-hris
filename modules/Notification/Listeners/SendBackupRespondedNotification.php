<?php

declare(strict_types=1);

namespace Modules\Notification\Listeners;

use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Leave\Events\LeaveBackupResponded;
use Modules\Notification\Actions\BuildLeaveNotificationPayload;
use Modules\Notification\Actions\SendLeaveNotification;
use Modules\Notification\DTOs\LeaveNotificationRecipientData;

final class SendBackupRespondedNotification implements ShouldQueueAfterCommit
{
    use InteractsWithQueue;

    public function __construct(
        private readonly LeaveRequestContract $requests,
        private readonly EmployeeContract $employees,
        private readonly BuildLeaveNotificationPayload $payloads,
        private readonly SendLeaveNotification $sender,
    ) {}

    public function handle(LeaveBackupResponded $event): void
    {
        $request = $this->requests->find($event->data->requestId);

        if ($request === null) {
            return;
        }

        $requester = $this->employees->findById($request->employeeId);

        if ($requester === null) {
            return;
        }

        $statusLabel = $event->accepted ? 'diterima' : 'ditolak';

        $payload = $this->payloads->handle(
            new LeaveRequestEventData(
                requestId: $request->id,
                employeeId: $request->employeeId,
                leaveTypeId: $request->leaveTypeId,
                status: $request->status,
                decisionId: null,
                actorUserId: $event->data->actorUserId,
            ),
            'Balasan Pengganti Cuti',
            sprintf('Pengganti telah %s penugasan pengganti.', $statusLabel),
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

        // Notify approver if different from requester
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
