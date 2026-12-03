<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use InvalidArgumentException;
use Modules\Leave\DTOs\HolidayData;
use Modules\Leave\Enums\HolidaySource;
use Modules\Leave\Enums\HolidayType;
use Modules\Leave\Models\Holiday;

final class SaveHoliday
{
    public function __construct(
        private readonly RecordAuditLog $auditLog,
    ) {}

    public function handle(HolidayData $data, int $actorUserId): Holiday
    {
        $name = trim($data->name);

        if ($name === '') {
            throw new InvalidArgumentException('Nama hari libur wajib diisi.');
        }

        if ($data->year !== $data->date->year) {
            throw new InvalidArgumentException('Tahun hari libur harus sesuai dengan tanggal.');
        }

        $duplicate = Holiday::query()
            ->whereDate('date', $data->date->toDateString())
            ->where('name', $name)
            ->when($data->id !== null, fn ($query) => $query->whereKeyNot($data->id))
            ->exists();

        if ($duplicate) {
            throw new InvalidArgumentException('kombinasi tanggal dan nama hari libur sudah ada.');
        }

        $holiday = $data->id === null
            ? new Holiday
            : Holiday::query()->findOrFail($data->id);

        $before = $holiday->exists ? $holiday->toArray() : null;

        $holiday->fill([
            'external_id' => null,
            'date' => $data->date,
            'name' => $name,
            'type' => $data->type,
            'description' => $data->description,
            'source' => HolidaySource::Manual,
            'year' => $data->year,
            'is_joint_leave' => $data->type === HolidayType::JointLeave,
            'is_active' => $data->isActive,
        ])->save();

        $this->auditLog->handle(
            action: $before === null ? 'holiday.created' : 'holiday.updated',
            auditable: $holiday,
            before: $before,
            after: $holiday->toArray(),
            actorUserId: $actorUserId,
        );

        return $holiday;
    }
}
