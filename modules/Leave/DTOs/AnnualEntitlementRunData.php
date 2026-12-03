<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

final readonly class AnnualEntitlementRunData
{
    public function __construct(
        public bool $available,
        public int $grantedEmployeeCount,
        public float $totalGrantedDays,
        public ?string $message = null,
    ) {}
}
