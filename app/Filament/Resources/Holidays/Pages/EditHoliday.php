<?php

declare(strict_types=1);

namespace App\Filament\Resources\Holidays\Pages;

use App\Filament\Resources\Holidays\HolidayResource;
use Carbon\CarbonImmutable;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Modules\Leave\Contracts\HolidayCalendarContract;
use Modules\Leave\DTOs\HolidayData;
use Modules\Leave\Enums\HolidaySource;
use Modules\Leave\Enums\HolidayType;
use Modules\Leave\Models\Holiday;

class EditHoliday extends EditRecord
{
    protected static string $resource = HolidayResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $date = CarbonImmutable::parse((string) $data['date']);
        $type = HolidayType::from((string) $data['type']);
        $description = isset($data['description']) ? trim((string) $data['description']) : '';

        $saved = app(HolidayCalendarContract::class)->saveHoliday(new HolidayData(
            id: (int) $record->getKey(),
            externalId: null,
            date: $date,
            name: (string) $data['name'],
            type: $type,
            description: $description === '' ? null : $description,
            source: HolidaySource::Manual,
            year: $date->year,
            isJointLeave: $type === HolidayType::JointLeave,
            isActive: (bool) ($data['is_active'] ?? true),
        ), (int) Auth::id());

        return Holiday::query()->findOrFail($saved->id);
    }
}
