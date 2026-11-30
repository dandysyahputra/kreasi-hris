<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveEntitlementRules\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class LeaveEntitlementRulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('leaveType.name')
                    ->label('Jenis Cuti')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('min_tenure_months')
                    ->label('Min (bln)')
                    ->sortable(),
                TextColumn::make('max_tenure_months')
                    ->label('Max (bln)')
                    ->formatStateUsing(fn ($state): string => $state === null ? '∞' : (string) $state)
                    ->sortable(),
                TextColumn::make('entitlement_days')
                    ->label('Hak (hari)')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Aktif')->native(false),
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
            ->defaultSort('min_tenure_months');
    }
}
