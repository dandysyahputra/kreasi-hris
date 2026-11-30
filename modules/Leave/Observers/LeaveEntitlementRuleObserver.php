<?php

declare(strict_types=1);

namespace Modules\Leave\Observers;

use Modules\Leave\Actions\RecordAuditLog;
use Modules\Leave\Models\LeaveEntitlementRule;

final class LeaveEntitlementRuleObserver
{
    public function __construct(private readonly RecordAuditLog $auditLog) {}

    public function created(LeaveEntitlementRule $rule): void
    {
        $this->auditLog->handle(
            action: 'leave_entitlement_rule.created',
            auditable: $rule,
            after: $rule->toArray(),
            actorUserId: $this->actorUserId(),
        );
    }

    public function updated(LeaveEntitlementRule $rule): void
    {
        $before = [];

        foreach (array_keys($rule->getChanges()) as $key) {
            $before[$key] = $rule->getRawOriginal($key);
        }

        $this->auditLog->handle(
            action: 'leave_entitlement_rule.updated',
            auditable: $rule,
            before: $before,
            after: $rule->toArray(),
            actorUserId: $this->actorUserId(),
        );
    }

    public function deleted(LeaveEntitlementRule $rule): void
    {
        $this->auditLog->handle(
            action: 'leave_entitlement_rule.deleted',
            auditable: $rule,
            before: $rule->toArray(),
            actorUserId: $this->actorUserId(),
        );
    }

    private function actorUserId(): ?int
    {
        $userId = auth()->id();

        return is_numeric($userId) ? (int) $userId : null;
    }
}
