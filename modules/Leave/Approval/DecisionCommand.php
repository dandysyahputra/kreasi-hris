<?php

declare(strict_types=1);

namespace Modules\Leave\Approval;

use Modules\Identity\Enums\UserRole;
use Modules\Leave\Enums\DecisionAction;

final readonly class DecisionCommand
{
    public function __construct(
        public int $requestId,
        public int $actorUserId,
        public UserRole $actorRole,
        public DecisionAction $decision,
        public ?string $reason,
        public ?string $confirmationNote,
    ) {}
}
