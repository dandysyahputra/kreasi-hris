<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

final readonly class LeaveRequestPreviewData
{
    /**
     * @param  array<string, string>  $errors
     */
    public function __construct(
        public bool $valid,
        public float $days,
        public ?float $balanceBefore,
        public ?float $balanceAfter,
        public ?float $quotaUsed,
        public ?float $quotaRemaining,
        public array $errors = [],
    ) {}
}
