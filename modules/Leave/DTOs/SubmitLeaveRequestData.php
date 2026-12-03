<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

use Carbon\CarbonImmutable;

final readonly class SubmitLeaveRequestData
{
    public function __construct(
        public int $employeeId,
        public int $leaveTypeId,
        public CarbonImmutable $startDate,
        public CarbonImmutable $endDate,
        public string $reason,
        public ?int $attachmentDocumentId,
        public int $actorUserId,
        public ?string $arrivalTime = null,
        public ?int $backupEmployeeId = null,
        public bool $backupIsApprover = false,
        public ?string $handoverNote = null,
    ) {}
}
