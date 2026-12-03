<?php

declare(strict_types=1);

namespace Modules\Leave\Contracts;

use Carbon\CarbonImmutable;
use Modules\Leave\DTOs\AnnualEntitlementPreviewData;
use Modules\Leave\DTOs\AnnualEntitlementRunData;

interface AnnualEntitlementContract
{
    public function preview(CarbonImmutable $asOfDate): AnnualEntitlementPreviewData;

    public function run(CarbonImmutable $asOfDate, ?int $actorUserId = null): AnnualEntitlementRunData;
}
