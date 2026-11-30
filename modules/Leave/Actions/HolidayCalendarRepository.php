<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Modules\Leave\Contracts\HolidayCalendarContract;
use Modules\Leave\DTOs\HolidayData;
use Modules\Leave\Models\Holiday;

final class HolidayCalendarRepository implements HolidayCalendarContract
{
    public function __construct(
        private readonly SaveHoliday $saveHoliday,
        private readonly DeleteHoliday $deleteHoliday,
        private readonly SyncHolidaysFromApi $syncHolidaysFromApi,
    ) {}

    public function activeDatesBetween(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return Holiday::query()
            ->where('is_active', true)
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->orderBy('date')
            ->get()
            ->map(function (Holiday $holiday): string {
                $date = $holiday->getAttribute('date');

                return $date instanceof CarbonImmutable ? $date->toDateString() : (string) $date;
            })
            ->all();
    }

    public function saveHoliday(HolidayData $data, int $actorUserId): HolidayData
    {
        return HolidayData::fromModel($this->saveHoliday->handle($data, $actorUserId));
    }

    public function deleteHoliday(int $id, int $actorUserId): void
    {
        $this->deleteHoliday->handle($id, $actorUserId);
    }

    public function syncHolidaysFromApi(int $year): int
    {
        return $this->syncHolidaysFromApi->handle($year);
    }
}
