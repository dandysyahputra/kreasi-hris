<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

final readonly class LeaveDayCalculationData
{
    public function __construct(
        public float $days,
    ) {}
}
