<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

final readonly class RespondToBackupRequestData
{
    public function __construct(
        public int $requestId,
        public int $actorUserId,
        public bool $accept,
        public ?string $note,
    ) {}
}
