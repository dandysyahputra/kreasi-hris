<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

use Carbon\CarbonImmutable;
use Modules\Leave\Enums\RequestStatus;

final readonly class LeaveRequestData
{
    public function __construct(
        public int $id,
        public int $employeeId,
        public int $leaveTypeId,
        public CarbonImmutable $startDate,
        public CarbonImmutable $endDate,
        public string $reason,
        public ?int $attachmentDocumentId,
        public float $days,
        public RequestStatus $status,
        public ?CarbonImmutable $submittedAt,
        public ?string $employeeName = null,
        public ?string $leaveTypeName = null,
        public ?int $backupEmployeeId = null,
        public ?string $backupStatus = null,
        public bool $backupIsApprover = false,
        public ?string $handoverNote = null,
        public ?string $backupName = null,
    ) {}
}
