<?php

declare(strict_types=1);

namespace Modules\Notification\Listeners;

use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Leave\Events\LeaveBackupUnavailable;
use Modules\Notification\Actions\BuildLeaveNotificationPayload;
use Modules\Notification\Actions\SendLeaveNotification;
use Modules\Notification\DTOs\LeaveNotificationRecipientData;

final class SendBackupUnavailableNotification implements ShouldQueueAfterCommit
{
    use InteractsWithQueue;

    public function __construct(
        private readonly LeaveRequestContract $requests,
        private readonly EmployeeContract $employees,
        private readonly BuildLeaveNotificationPayload $payloads,
        private readonly SendLeaveNotification $sender,
    ) {}

    public function handle(LeaveBackupUnavailable $event): void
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
                actorUserId: null,
            ),
            'Peringatan Pengganti Tidak Tersedia',
            'Pengganti yang Anda pilih sedang tidak tersedia pada tanggal pengajuan.',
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

        // Notify admins
        $adminUsers = $this->resolveAdminUsers($event->data->actorUserId);

        if ($adminUsers !== []) {
            $this->sender->handle($adminUsers, $payload);
        }
    }

    /**
     * @return list<LeaveNotificationRecipientData>
     */
    private function resolveAdminUsers(int $actorUserId): array
    {
        // This is a simplified approach; in practice the EmployeeContract
        // would need a method to find users by role. For now, return empty.
        return [];
    }
}
