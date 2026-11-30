<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

final readonly class LeaveDecisionEligibilityData
{
    public function __construct(
        public bool $canDecide,
        public bool $requiresOnBehalfNote,
        public bool $canCancel,
        public bool $isOwnRequest,
    ) {}
}
