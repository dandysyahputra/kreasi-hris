<?php

declare(strict_types=1);

namespace Modules\Leave\Contracts;

use Carbon\CarbonImmutable;
use Modules\Leave\DTOs\HolidayData;

interface HolidayCalendarContract
{
    /**
     * @return list<string> Y-m-d dates
     */
    public function activeDatesBetween(CarbonImmutable $start, CarbonImmutable $end): array;

    public function saveHoliday(HolidayData $data, int $actorUserId): HolidayData;

    public function deleteHoliday(int $id, int $actorUserId): void;

    public function syncHolidaysFromApi(int $year): int;
}
