<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveEntitlementRules\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LeaveEntitlementRuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('leave_type_id')
                    ->label('Jenis Cuti')
                    ->relationship('leaveType', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('min_tenure_months')
                    ->label('Masa Kerja Min (bulan)')
                    ->numeric()
                    ->minValue(0)
                    ->required(),
                TextInput::make('max_tenure_months')
                    ->label('Masa Kerja Max (bulan)')
                    ->numeric()
                    ->minValue(0)
                    ->nullable()
                    ->helperText('Kosongkan untuk tanpa batas atas.'),
                TextInput::make('entitlement_days')
                    ->label('Hak Cuti (hari)')
                    ->numeric()
                    ->minValue(0)
                    ->step('0.01')
                    ->required(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->required(),
            ]);
    }
}
