<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Contracts\UserRecipientContract;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\DTOs\LeaveRequestDecisionData;
use Modules\Leave\Enums\DecisionAction;
use Modules\Leave\Models\LeaveRequestDecision;

final class LeaveRequestDecisionRepository
{
    public function __construct(
        private readonly EmployeeContract $employees,
        private readonly UserRecipientContract $users,
    ) {}

    /**
     * @param  list<int>  $requestIds
     * @return array<int, LeaveRequestDecisionData>
     */
    public function latestForRequests(array $requestIds): array
    {
        $ids = array_values(array_unique(array_filter($requestIds, static fn (int $id): bool => $id > 0)));

        if ($ids === []) {
            return [];
        }

        $latest = [];
        $decisions = LeaveRequestDecision::query()
            ->whereIn('leave_request_id', $ids)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        foreach ($decisions as $decision) {
            $requestId = (int) $decision->getAttribute('leave_request_id');

            if (isset($latest[$requestId])) {
                continue;
            }

            $latest[$requestId] = $this->toData($decision);
        }

        return $latest;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): LeaveRequestDecision
    {
        return LeaveRequestDecision::query()->create($attributes);
    }

    public function toData(LeaveRequestDecision $decision): LeaveRequestDecisionData
    {
        $createdAt = $decision->getAttribute('created_at');
        $action = $decision->getAttribute('decision');
        $role = $decision->getAttribute('actor_role');
        $actorUserId = (int) $decision->getAttribute('actor_user_id');
        $onBehalfOfEmployeeId = $decision->getAttribute('on_behalf_of_employee_id') !== null
            ? (int) $decision->getAttribute('on_behalf_of_employee_id')
            : null;

        $actor = $this->employees->findByUserId($actorUserId);
        $user = $actor === null
            ? ($this->users->findByIds([$actorUserId])[0] ?? null)
            : null;
        $onBehalfOfEmployee = $onBehalfOfEmployeeId !== null
            ? $this->employees->findById($onBehalfOfEmployeeId)
            : null;

        return new LeaveRequestDecisionData(
            id: (int) $decision->getKey(),
            leaveRequestId: (int) $decision->getAttribute('leave_request_id'),
            decision: $action instanceof DecisionAction ? $action : DecisionAction::from((string) $action),
            actorUserId: $actorUserId,
            actorRole: $role instanceof UserRole ? $role : UserRole::from((string) $role),
            onBehalfOfEmployeeId: $onBehalfOfEmployeeId,
            confirmationNote: $decision->getAttribute('confirmation_note') !== null
                ? (string) $decision->getAttribute('confirmation_note')
                : null,
            reason: $decision->getAttribute('reason') !== null
                ? (string) $decision->getAttribute('reason')
                : null,
            decidedAt: $createdAt instanceof CarbonInterface ? CarbonImmutable::instance($createdAt) : CarbonImmutable::parse((string) $createdAt),
            actorName: $actor?->name ?? $user?->name,
            onBehalfOfEmployeeName: $onBehalfOfEmployee?->name,
        );
    }
}
