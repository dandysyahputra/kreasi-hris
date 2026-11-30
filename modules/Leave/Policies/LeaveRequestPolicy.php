<?php

declare(strict_types=1);

namespace Modules\Leave\Policies;

use Modules\Identity\Enums\UserRole;
use Modules\Leave\Approval\ApprovalContext;
use Modules\Leave\Enums\RequestStatus;

final class LeaveRequestPolicy
{
    public function view(ApprovalContext $context): bool
    {
        if ($context->isRequester() || $context->actorRole->isAdmin()) {
            return true;
        }

        return $context->isAssignedApprover();
    }

    public function decide(ApprovalContext $context): bool
    {
        if ($context->isRequester()) {
            return false;
        }

        if ($context->isAssignedApprover()) {
            return true;
        }

        if ($context->actorRole === UserRole::SuperAdmin) {
            return true;
        }

        return $context->actorRole === UserRole::Admin && $context->assignedApprover !== null;
    }

    public function cancel(ApprovalContext $context): bool
    {
        if ($context->isRequester()) {
            return $context->request->status === RequestStatus::Submitted;
        }

        return $this->decide($context);
    }
}
