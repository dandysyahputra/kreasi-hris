<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveEntitlementRules\Schemas;

use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Modules\Leave\Models\LeaveEntitlementRule;
use Modules\Leave\Models\LeaveType;

class LeaveEntitlementRuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('leave_type_id')
                    ->label('Jenis Cuti')
                    ->options(fn (): array => LeaveType::query()
                        ->where('code', 'ANNUAL_LEAVE')
                        ->where('deducts_balance', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->preload()
                    ->rules([
                        Rule::exists('leave_types', 'id')
                            ->where('code', 'ANNUAL_LEAVE')
                            ->where('deducts_balance', true),
                    ])
                    ->required(),
                TextInput::make('min_tenure_months')
                    ->label('Masa Kerja Min (bulan)')
                    ->numeric()
                    ->minValue(0)
                    ->required()
                    ->rules(fn (Get $get, ?Model $record): array => [
                        function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                            $minimum = $get('min_tenure_months');
                            $maximum = $get('max_tenure_months');

                            if (! is_numeric($minimum)) {
                                return;
                            }

                            if ($maximum !== null && $maximum !== '' && ! is_numeric($maximum)) {
                                return;
                            }

                            if ($maximum !== null && $maximum !== '' && (float) $maximum < (float) $minimum) {
                                $fail('Masa kerja maksimal harus lebih besar atau sama dengan masa kerja minimal.');

                                return;
                            }

                            $leaveTypeId = $get('leave_type_id');

                            if (! is_numeric($leaveTypeId)) {
                                return;
                            }

                            $query = LeaveEntitlementRule::query()
                                ->where('leave_type_id', (int) $leaveTypeId)
                                ->where(function (Builder $query) use ($minimum): void {
                                    $query->whereNull('max_tenure_months')
                                        ->orWhere('max_tenure_months', '>=', $minimum);
                                });

                            if ($maximum !== null && $maximum !== '') {
                                $query->where('min_tenure_months', '<=', $maximum);
                            }

                            if ($record?->exists) {
                                $query->where('id', '<>', $record->getKey());
                            }

                            if ($query->exists()) {
                                $fail('Rentang masa kerja bertumpang tindih dengan aturan lain.');
                            }
                        },
                    ]),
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
