<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveBalanceEntries\Tables;

use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Employee\Models\Employee;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveType;

class LeaveBalanceEntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->addSelect([
                'employee_name' => User::query()
                    ->select('name')
                    ->whereIn('id', Employee::query()
                        ->select('user_id')
                        ->whereColumn('employees.id', 'leave_balance_entries.employee_id'))
                    ->limit(1),
            ]))
            ->columns([
                TextColumn::make('employee_name')
                    ->label('Nama Karyawan')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('employee_id')
                    ->label('Karyawan ID')
                    ->sortable(),
                TextColumn::make('current_balance')
                    ->label('Saldo Saat Ini')
                    ->state(fn (LeaveBalanceEntry $record): float => app(LeaveBalanceContract::class)->balanceFor(
                        (int) $record->getAttribute('employee_id'),
                        (int) $record->getAttribute('leave_type_id'),
                        CarbonImmutable::today(config('app.display_timezone')),
                    ))
                    ->numeric(decimalPlaces: 2),
                TextColumn::make('leaveType.name')
                    ->label('Jenis Cuti')
                    ->sortable(),
                TextColumn::make('entry_type')
                    ->label('Jenis Entri')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof LeaveBalanceEntryType
                        ? $state->getLabel()
                        : (LeaveBalanceEntryType::tryFrom((string) $state)?->getLabel() ?? (string) $state)),
                TextColumn::make('amount_days')
                    ->label('Jumlah Hari')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                TextColumn::make('effective_date')
                    ->label('Tanggal Efektif')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('reason')
                    ->label('Alasan')
                    ->wrap()
                    ->toggleable(),
                TextColumn::make('discussed_with')
                    ->label('Didiskusikan Dengan')
                    ->toggleable(),
                TextColumn::make('actor_user_id')
                    ->label('Dicatat Oleh')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Dicatat')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('employee_id')
                    ->label('Karyawan')
                    ->options(fn (): array => Employee::query()
                        ->with('user')
                        ->get()
                        ->mapWithKeys(fn (Employee $employee): array => [
                            $employee->id => ($employee->user && $employee->user->getAttribute('name')) ? (string) $employee->user->getAttribute('name') : 'Karyawan '.$employee->id,
                        ])
                        ->sort()
                        ->all())
                    ->searchable()
                    ->preload(),
                SelectFilter::make('leave_type_id')
                    ->label('Jenis Cuti')
                    ->options(fn (): array => LeaveType::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([])
            ->toolbarActions([])
            ->defaultSort('created_at', 'desc');
    }
}
