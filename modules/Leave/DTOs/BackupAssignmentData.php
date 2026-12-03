<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

use Carbon\CarbonImmutable;

final readonly class BackupAssignmentData
{
    public function __construct(
        public int $requestId,
        public string $requesterName,
        public string $leaveTypeName,
        public CarbonImmutable $startDate,
        public CarbonImmutable $endDate,
        public ?string $handoverNote,
        public string $backupStatus,
    ) {}
}
