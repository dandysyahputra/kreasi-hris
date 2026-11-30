<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Modules\Leave\Contracts\HolidayCalendarContract;
use Modules\Leave\Contracts\LeaveDayCalculatorContract;
use Modules\Leave\DTOs\LeaveDayCalculationData;
use Modules\Leave\Enums\DayCountMode;

final class LeaveDayCalculator implements LeaveDayCalculatorContract
{
    public function __construct(
        private readonly CalculateLeaveDays $calculateDays,
        private readonly HolidayCalendarContract $holidays,
    ) {}

    public function calculate(
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        DayCountMode $dayCountMode,
    ): LeaveDayCalculationData {
        $start = $startDate->startOfDay();
        $end = $endDate->startOfDay();

        return new LeaveDayCalculationData(
            days: $this->calculateDays->handle(
                startDate: $start,
                endDate: $end,
                dayCountMode: $dayCountMode,
                holidayDates: $this->holidays->activeDatesBetween($start, $end),
            ),
        );
    }
}
