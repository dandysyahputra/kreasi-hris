<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

use Modules\Leave\Enums\RequestStatus;

final readonly class LeaveRequestEventData
{
    public function __construct(
        public int $requestId,
        public int $employeeId,
        public int $leaveTypeId,
        public RequestStatus $status,
        public ?int $decisionId = null,
        public ?int $actorUserId = null,
    ) {}
}
