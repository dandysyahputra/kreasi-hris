<?php

declare(strict_types=1);

namespace Modules\Leave\Observers;

use Modules\Leave\Actions\RecordAuditLog;
use Modules\Leave\Models\LeaveType;

final class LeaveTypeObserver
{
    public function __construct(private readonly RecordAuditLog $auditLog) {}

    public function created(LeaveType $leaveType): void
    {
        $this->auditLog->handle(
            action: 'leave_type.created',
            auditable: $leaveType,
            after: $leaveType->toArray(),
            actorUserId: $this->actorUserId(),
        );
    }

    public function updated(LeaveType $leaveType): void
    {
        $before = [];

        foreach (array_keys($leaveType->getChanges()) as $key) {
            $before[$key] = $leaveType->getRawOriginal($key);
        }

        $this->auditLog->handle(
            action: 'leave_type.updated',
            auditable: $leaveType,
            before: $before,
            after: $leaveType->toArray(),
            actorUserId: $this->actorUserId(),
        );
    }

    public function deleted(LeaveType $leaveType): void
    {
        $this->auditLog->handle(
            action: 'leave_type.deleted',
            auditable: $leaveType,
            before: $leaveType->toArray(),
            actorUserId: $this->actorUserId(),
        );
    }

    private function actorUserId(): ?int
    {
        $userId = auth()->id();

        return is_numeric($userId) ? (int) $userId : null;
    }
}
