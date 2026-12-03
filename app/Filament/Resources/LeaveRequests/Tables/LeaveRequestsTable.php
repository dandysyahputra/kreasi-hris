<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveRequests\Tables;

use App\Filament\Resources\LeaveRequests\Actions\LeaveRequestDecisionActions;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveType;

class LeaveRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee_id')
                    ->label('Karyawan')
                    ->searchable(false)
                    ->sortable()
                    ->formatStateUsing(function ($state): string {
                        $employee = app(EmployeeContract::class)->findById((int) $state);

                        return $employee?->name ?? 'Karyawan #'.(string) $state;
                    }),
                TextColumn::make('leave_type_id')
                    ->label('Jenis Pengajuan')
                    ->searchable(false)
                    ->sortable()
                    ->formatStateUsing(function ($state): string {
                        $leaveType = LeaveType::query()->find((int) $state);

                        return $leaveType?->name ?? 'Jenis #'.(string) $state;
                    }),
                TextColumn::make('start_date')
                    ->label('Mulai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label('Selesai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('days')
                    ->label('Hari')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof RequestStatus ? $state->getLabel() : (RequestStatus::tryFrom((string) $state)?->getLabel() ?? (string) $state)),
                TextColumn::make('submitted_at')
                    ->label('Diajukan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'submitted' => 'Diajukan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        'cancelled' => 'Dibatalkan',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                ...LeaveRequestDecisionActions::make(),
            ])
            ->defaultSort('id', 'desc');
    }
}
