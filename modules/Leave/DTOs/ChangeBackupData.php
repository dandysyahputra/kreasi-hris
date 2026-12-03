<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

final readonly class ChangeBackupData
{
    public function __construct(
        public int $requestId,
        public int $actorUserId,
        public ?int $backupEmployeeId,
        public bool $backupIsApprover,
        public ?string $handoverNote,
        public ?string $confirmationNote,
    ) {}
}
