<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Modules\Identity\Enums\UserRole;
use Modules\Leave\Approval\ResolveApprovalContext;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\Policies\LeaveRequestPolicy;

final class ListPendingLeaveRequests
{
    public function __construct(
        private readonly LeaveRequestRepository $requests,
        private readonly ResolveApprovalContext $resolveContext,
        private readonly LeaveRequestPolicy $policy,
    ) {}

    /**
     * @return list<LeaveRequestData>
     */
    public function handle(int $actorUserId, UserRole $actorRole): array
    {
        $pending = [];

        foreach ($this->requests->submittedRequests() as $model) {
            $request = $this->requests->toData($model);
            $context = $this->resolveContext->handle($request, $actorUserId, $actorRole);

            if ($this->policy->decide($context)) {
                $pending[] = $request;
            }
        }

        return $pending;
    }
}
