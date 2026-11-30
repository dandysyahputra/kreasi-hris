<?php

declare(strict_types=1);

namespace Modules\Leave\Contracts;

use Carbon\CarbonImmutable;
use Modules\Leave\DTOs\LeaveDayCalculationData;
use Modules\Leave\Enums\DayCountMode;

interface LeaveDayCalculatorContract
{
    public function calculate(
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        DayCountMode $dayCountMode,
    ): LeaveDayCalculationData;
}
