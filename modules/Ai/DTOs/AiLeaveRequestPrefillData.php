<?php

declare(strict_types=1);

namespace Modules\Ai\DTOs;

final readonly class AiLeaveRequestPrefillData
{
    public function __construct(
        public ?string $leaveTypeCode,
        public ?string $startDate,
        public ?string $endDate,
        public ?string $arrivalTime,
    ) {}
}
