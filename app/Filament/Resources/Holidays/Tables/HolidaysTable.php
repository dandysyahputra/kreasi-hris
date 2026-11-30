<?php

declare(strict_types=1);

namespace App\Filament\Resources\Holidays\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Modules\Leave\Contracts\HolidayCalendarContract;
use Modules\Leave\Enums\HolidaySource;
use Modules\Leave\Enums\HolidayType;
use Modules\Leave\Models\Holiday;

class HolidaysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Hari Libur')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof HolidayType
                        ? $state->getLabel()
                        : (HolidayType::tryFrom((string) $state)?->getLabel() ?? (string) $state)),
                TextColumn::make('source')
                    ->label('Sumber')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof HolidaySource
                        ? $state->getLabel()
                        : (HolidaySource::tryFrom((string) $state)?->getLabel() ?? (string) $state)),
                TextColumn::make('description')
                    ->label('Keterangan')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('year')
                    ->label('Tahun')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(collect(HolidayType::cases())
                        ->mapWithKeys(fn (HolidayType $type): array => [$type->value => $type->getLabel()])
                        ->all()),
                SelectFilter::make('source')
                    ->label('Sumber')
                    ->options(collect(HolidaySource::cases())
                        ->mapWithKeys(fn (HolidaySource $source): array => [$source->value => $source->getLabel()])
                        ->all()),
                TernaryFilter::make('is_active')
                    ->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->using(function (Holiday $record): void {
                        app(HolidayCalendarContract::class)
                            ->deleteHoliday((int) $record->getKey(), (int) Auth::id());
                    }),
            ])
            ->toolbarActions([])
            ->defaultSort('date', 'desc');
    }
}
