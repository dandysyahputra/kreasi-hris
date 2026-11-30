<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveEntitlementRules;

use App\Filament\Resources\LeaveEntitlementRules\Pages\CreateLeaveEntitlementRule;
use App\Filament\Resources\LeaveEntitlementRules\Pages\EditLeaveEntitlementRule;
use App\Filament\Resources\LeaveEntitlementRules\Pages\ListLeaveEntitlementRules;
use App\Filament\Resources\LeaveEntitlementRules\Schemas\LeaveEntitlementRuleForm;
use App\Filament\Resources\LeaveEntitlementRules\Tables\LeaveEntitlementRulesTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Models\LeaveEntitlementRule;
use UnitEnum;

class LeaveEntitlementRuleResource extends Resource
{
    protected static ?string $model = LeaveEntitlementRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?string $modelLabel = 'Aturan Hak Cuti';

    protected static ?string $pluralModelLabel = 'Aturan Hak Cuti';

    protected static string|UnitEnum|null $navigationGroup = 'Cuti & Izin';

    protected static ?int $navigationSort = 20;

    public static function canCreate(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        $role = $user->getAttribute('role');

        return $role === UserRole::SuperAdmin || $role === 'super_admin';
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        $role = $user->getAttribute('role');

        return $role === UserRole::SuperAdmin || $role === 'super_admin';
    }

    public static function canDelete(Model $record): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        $role = $user->getAttribute('role');

        return $role === UserRole::SuperAdmin || $role === 'super_admin';
    }

    public static function form(Schema $schema): Schema
    {
        return LeaveEntitlementRuleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LeaveEntitlementRulesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeaveEntitlementRules::route('/'),
            'create' => CreateLeaveEntitlementRule::route('/create'),
            'edit' => EditLeaveEntitlementRule::route('/{record}/edit'),
        ];
    }
}
