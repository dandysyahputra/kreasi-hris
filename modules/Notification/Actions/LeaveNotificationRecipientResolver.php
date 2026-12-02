<?php

declare(strict_types=1);

namespace Modules\Notification\Actions;

use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Contracts\UserRecipientContract;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Notification\Contracts\LeaveNotificationRecipientResolverContract;
use Modules\Notification\DTOs\LeaveNotificationRecipientData;

final class LeaveNotificationRecipientResolver implements LeaveNotificationRecipientResolverContract
{
    public function __construct(
        private readonly EmployeeContract $employees,
        private readonly UserRecipientContract $users,
    ) {}

    /**
     * @return list<LeaveNotificationRecipientData>
     */
    public function recipientsForSubmitted(LeaveRequestEventData $event): array
    {
        $employee = $this->employees->findById($event->employeeId);

        if ($employee === null) {
            return [];
        }

        $approverId = $employee->approverId;
        if ($approverId !== null && $approverId !== $employee->id) {
            $approver = $this->employees->findById($approverId);
            if ($approver !== null && $approver->isActive) {
                return $this->recipientsByUserIds([$approver->userId]);
            }
        }

        return $this->recipientsByUserIds($this->users->userIdsByRole(UserRole::SuperAdmin));
    }

    /**
     * @return list<LeaveNotificationRecipientData>
     */
    public function recipientsForDecision(LeaveRequestEventData $event): array
    {
        return $this->recipientsForRequester($event->employeeId);
    }

    /**
     * @return list<LeaveNotificationRecipientData>
     */
    public function recipientsForCancelled(LeaveRequestEventData $event): array
    {
        $employee = $this->employees->findById($event->employeeId);

        if ($employee === null) {
            return [];
        }

        if ($event->actorUserId !== null && $event->actorUserId === $employee->userId) {
            return $this->recipientsForSubmitted($event);
        }

        return $this->recipientsByUserIds([$employee->userId]);
    }

    /**
     * @return list<LeaveNotificationRecipientData>
     */
    private function recipientsForRequester(int $employeeId): array
    {
        $employee = $this->employees->findById($employeeId);

        if ($employee === null) {
            return [];
        }

        return $this->recipientsByUserIds([$employee->userId]);
    }

    /**
     * @param  list<int>  $userIds
     * @return list<LeaveNotificationRecipientData>
     */
    private function recipientsByUserIds(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter($userIds, static fn (int $id): bool => $id > 0)));

        if ($ids === []) {
            return [];
        }

        $recipients = $this->users->findByIds($ids);

        $mapped = array_map(
            static fn ($recipient): LeaveNotificationRecipientData => new LeaveNotificationRecipientData(
                userId: $recipient->id,
                email: $recipient->email,
                name: $recipient->name,
            ),
            $recipients,
        );

        /** @var list<LeaveNotificationRecipientData> $mapped */
        return $mapped;
    }
}
