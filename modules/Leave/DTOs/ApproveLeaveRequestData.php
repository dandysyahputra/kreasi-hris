<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

use Modules\Identity\Enums\UserRole;

final readonly class ApproveLeaveRequestData
{
    public function __construct(
        public int $requestId,
        public int $actorUserId,
        public UserRole $actorRole,
        public ?string $confirmationNote = null,
        public ?string $reason = null,
    ) {}
}
