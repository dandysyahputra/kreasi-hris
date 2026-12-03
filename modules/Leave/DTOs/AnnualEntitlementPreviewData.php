<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

final readonly class AnnualEntitlementPreviewData
{
    public function __construct(
        public bool $available,
        public int $eligibleEmployeeCount,
        public float $totalEntitlementDays,
        public ?string $message = null,
    ) {}
}
