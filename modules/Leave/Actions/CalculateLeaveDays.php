<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use DateInterval;
use InvalidArgumentException;
use Modules\Leave\Enums\DayCountMode;

final class CalculateLeaveDays
{
    /**
     * @param  list<string>  $holidayDates  Y-m-d dates
     */
    public function handle(
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        DayCountMode $dayCountMode,
        array $holidayDates = [],
    ): float {
        if ($endDate->lessThan($startDate)) {
            throw new InvalidArgumentException('Tanggal akhir harus sama atau setelah tanggal mulai.');
        }

        $holidays = array_fill_keys($holidayDates, true);
        $cursor = $startDate->startOfDay();
        $last = $endDate->startOfDay();
        $days = 0;
        $interval = new DateInterval('P1D');

        while ($cursor->lessThanOrEqualTo($last)) {
            $date = $cursor->toDateString();

            if ($dayCountMode === DayCountMode::CalendarDay) {
                $days++;
            } elseif ((int) $cursor->format('N') !== 7 && ! isset($holidays[$date])) {
                $days++;
            }

            $cursor = $cursor->add($interval);
        }

        return (float) $days;
    }
}
