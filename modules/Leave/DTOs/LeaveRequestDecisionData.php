<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

use Carbon\CarbonImmutable;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Enums\DecisionAction;

final readonly class LeaveRequestDecisionData
{
    public function __construct(
        public int $id,
        public int $leaveRequestId,
        public DecisionAction $decision,
        public int $actorUserId,
        public UserRole $actorRole,
        public ?int $onBehalfOfEmployeeId,
        public ?string $confirmationNote,
        public ?string $reason,
        public CarbonImmutable $decidedAt,
        public ?string $actorName = null,
        public ?string $onBehalfOfEmployeeName = null,
    ) {}

    public function historyLabel(): string
    {
        if ($this->onBehalfOfEmployeeId === null) {
            return $this->decision->getLabel();
        }

        $roleLabel = strtolower($this->actorRole->label());

        return $this->decision->getLabel()." (diproses {$roleLabel} atas nama atasan)";
    }
}
