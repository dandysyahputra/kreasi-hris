<?php

declare(strict_types=1);

namespace Modules\Leave\Approval;

use Modules\Employee\DTOs\EmployeeData;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\DTOs\LeaveRequestData;

final readonly class ApprovalContext
{
    public function __construct(
        public LeaveRequestData $request,
        public EmployeeData $requester,
        public ?EmployeeData $actorEmployee,
        public int $actorUserId,
        public UserRole $actorRole,
        public ?EmployeeData $assignedApprover,
    ) {}

    public function isRequester(): bool
    {
        if ($this->actorUserId === $this->requester->userId) {
            return true;
        }

        return $this->actorEmployee !== null && $this->actorEmployee->id === $this->requester->id;
    }

    public function isAssignedApprover(): bool
    {
        return $this->actorEmployee !== null
            && $this->actorEmployee->isActive
            && $this->assignedApprover !== null
            && $this->actorEmployee->id === $this->assignedApprover->id;
    }

    public function onBehalfOfEmployeeId(): ?int
    {
        if ($this->assignedApprover === null || $this->isAssignedApprover()) {
            return null;
        }

        if (! $this->actorRole->isAdmin()) {
            return null;
        }

        return $this->assignedApprover->id;
    }
}
