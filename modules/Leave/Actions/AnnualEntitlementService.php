<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Modules\Leave\Contracts\AnnualEntitlementContract;
use Modules\Leave\DTOs\AnnualEntitlementPreviewData;
use Modules\Leave\DTOs\AnnualEntitlementRunData;

final class AnnualEntitlementService implements AnnualEntitlementContract
{
    public function __construct(
        private readonly PreviewAnnualEntitlements $previewAction,
        private readonly RunAnnualEntitlements $runAction,
    ) {}

    public function preview(CarbonImmutable $asOfDate): AnnualEntitlementPreviewData
    {
        return $this->previewAction->handle($asOfDate);
    }

    public function run(CarbonImmutable $asOfDate, ?int $actorUserId = null): AnnualEntitlementRunData
    {
        return $this->runAction->handle($asOfDate, $actorUserId);
    }
}
