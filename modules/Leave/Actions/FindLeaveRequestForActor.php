<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Modules\Identity\Enums\UserRole;
use Modules\Leave\Approval\ResolveApprovalContext;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\Policies\LeaveRequestPolicy;

final class FindLeaveRequestForActor
{
    public function __construct(
        private readonly LeaveRequestRepository $requests,
        private readonly ResolveApprovalContext $resolveContext,
        private readonly LeaveRequestPolicy $policy,
    ) {}

    public function handle(int $requestId, int $actorUserId, UserRole $actorRole): ?LeaveRequestData
    {
        $model = $this->requests->find($requestId);

        if ($model === null) {
            return null;
        }

        $request = $this->requests->toData($model);
        $context = $this->resolveContext->handle($request, $actorUserId, $actorRole);

        return $this->policy->view($context) ? $request : null;
    }
}
