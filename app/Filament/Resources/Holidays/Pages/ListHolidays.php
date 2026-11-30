<?php

declare(strict_types=1);

namespace App\Filament\Resources\Holidays\Pages;

use App\Filament\Resources\Holidays\HolidayResource;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Modules\Leave\Contracts\HolidayCalendarContract;

class ListHolidays extends ListRecords
{
    protected static string $resource = HolidayResource::class;

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncHolidays')
                ->label('Sinkron dari API')
                ->visible(fn (): bool => filled(config('services.libur.key')) && filled(config('services.libur.url')))
                ->form([
                    TextInput::make('year')
                        ->label('Tahun')
                        ->numeric()
                        ->required()
                        ->default(CarbonImmutable::today((string) config('app.display_timezone'))->year),
                ])
                ->action(function (array $data): void {
                    $count = app(HolidayCalendarContract::class)->syncHolidaysFromApi((int) $data['year']);

                    Notification::make()
                        ->title(sprintf('%d hari libur disinkronkan.', $count))
                        ->success()
                        ->send();
                }),
        ];
    }
}
