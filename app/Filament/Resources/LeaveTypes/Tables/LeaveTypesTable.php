<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveTypes\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class LeaveTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('unit')
                    ->label('Satuan')
                    ->badge()
                    ->sortable(),
                TextColumn::make('day_count_mode')
                    ->label('Hitung')
                    ->badge()
                    ->sortable(),
                IconColumn::make('deducts_balance')
                    ->label('Potong Saldo')
                    ->boolean(),
                TextColumn::make('attachment_requirement')
                    ->label('Lampiran')
                    ->badge(),
                TextColumn::make('quota_limit')
                    ->label('Kuota')
                    ->formatStateUsing(fn ($state, $record): string => $state === null
                        ? '-'
                        : $state.' / '.($record->quota_period?->getLabel() ?? '-'))
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Aktif')
                    ->native(false),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ])
            ->defaultSort('name');
    }
}
