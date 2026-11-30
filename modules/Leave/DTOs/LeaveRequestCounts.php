<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

final readonly class LeaveRequestCounts
{
    public function __construct(
        public int $submitted,
        public int $approved,
        public int $rejected,
        public int $cancelled,
    ) {}
}
