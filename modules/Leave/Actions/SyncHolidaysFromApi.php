<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\Leave\Enums\HolidaySource;
use Modules\Leave\Enums\HolidayType;
use Modules\Leave\Models\Holiday;
use UnexpectedValueException;

final class SyncHolidaysFromApi
{
    public function __construct(
        private readonly RecordAuditLog $auditLog,
    ) {}

    public function handle(int $year): int
    {
        $response = Http::withHeaders([
            'x-api-key' => (string) config('services.libur.key'),
        ])->get((string) config('services.libur.url'), ['tahun' => $year]);

        $response->throw();

        $rows = $response->json('data');

        if (! is_array($rows)) {
            throw new UnexpectedValueException('Holiday API response does not contain a data array.');
        }

        return DB::transaction(fn (): int => $this->storeRows($rows));
    }

    /**
     * @param  array<mixed>  $rows
     */
    private function storeRows(array $rows): int
    {
        $synced = 0;

        foreach ($rows as $row) {
            $holidayAttributes = $this->toHolidayAttributes($row);

            $existing = Holiday::query()
                ->where('external_id', $holidayAttributes['external_id'])
                ->first();

            if ($existing?->getAttribute('source') === HolidaySource::Manual) {
                continue;
            }

            $manualByDate = Holiday::query()
                ->whereDate('date', $holidayAttributes['date']->toDateString())
                ->where('source', HolidaySource::Manual)
                ->exists();

            if ($manualByDate) {
                continue;
            }

            $before = $existing?->toArray();

            $holiday = Holiday::query()->updateOrCreate(
                ['external_id' => $holidayAttributes['external_id']],
                $holidayAttributes,
            );

            $this->auditLog->handle(
                action: $before === null ? 'holiday.synced' : 'holiday.updated',
                auditable: $holiday,
                before: $before,
                after: $holiday->toArray(),
                reason: 'Sinkronisasi kalender libur dari API.',
            );

            $synced++;
        }

        return $synced;
    }

    /**
     * @return array<string, mixed>
     */
    private function toHolidayAttributes(mixed $row): array
    {
        if (! is_array($row)) {
            throw new UnexpectedValueException('Holiday API row is not an object.');
        }

        $externalId = $row['id'] ?? null;
        $dateString = $row['date'] ?? null;
        $name = $row['name'] ?? null;

        if (! is_string($externalId) || $externalId === '') {
            throw new UnexpectedValueException('Holiday API row is missing a valid id.');
        }

        if (! is_string($dateString)) {
            throw new UnexpectedValueException('Holiday API row is missing a valid date.');
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $dateString);

        if (! $date instanceof CarbonImmutable || $date->toDateString() !== $dateString) {
            throw new UnexpectedValueException('Holiday API returned an invalid date: '.$dateString);
        }

        if (! is_string($name) || $name === '') {
            throw new UnexpectedValueException('Holiday API row is missing a valid name.');
        }

        $description = $row['description'] ?? null;
        $isJointLeave = (bool) ($row['is_joint_leave'] ?? false);

        return [
            'external_id' => $externalId,
            'date' => $date,
            'name' => $name,
            'type' => $isJointLeave ? HolidayType::JointLeave : HolidayType::National,
            'description' => is_string($description) ? $description : null,
            'source' => HolidaySource::Api,
            'year' => $date->year,
            'is_joint_leave' => $isJointLeave,
            'is_active' => (bool) ($row['is_active'] ?? true),
        ];
    }
}
