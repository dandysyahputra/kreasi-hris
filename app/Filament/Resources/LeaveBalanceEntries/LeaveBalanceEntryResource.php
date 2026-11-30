<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveBalanceEntries;

use App\Filament\Resources\LeaveBalanceEntries\Pages\ListLeaveBalanceEntries;
use App\Filament\Resources\LeaveBalanceEntries\Tables\LeaveBalanceEntriesTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Leave\Models\LeaveBalanceEntry;
use UnitEnum;

class LeaveBalanceEntryResource extends Resource
{
    protected static ?string $model = LeaveBalanceEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?string $modelLabel = 'Riwayat Saldo Cuti';

    protected static ?string $pluralModelLabel = 'Riwayat Saldo Cuti';

    protected static string|UnitEnum|null $navigationGroup = 'Cuti & Izin';

    protected static ?int $navigationSort = 40;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return LeaveBalanceEntriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeaveBalanceEntries::route('/'),
        ];
    }
}
