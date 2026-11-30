<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveRequests\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Modules\Leave\Enums\RequestStatus;

class LeaveRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('id')
                    ->label('ID Pengajuan')
                    ->disabled(),
                TextInput::make('employee_id')
                    ->label('ID Karyawan')
                    ->disabled(),
                TextInput::make('leave_type_id')
                    ->label('ID Jenis Pengajuan')
                    ->disabled(),
                TextInput::make('start_date')
                    ->label('Tanggal Mulai')
                    ->disabled(),
                TextInput::make('end_date')
                    ->label('Tanggal Selesai')
                    ->disabled(),
                TextInput::make('days')
                    ->label('Jumlah Hari')
                    ->disabled(),
                TextInput::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn ($state): string => $state instanceof RequestStatus ? $state->getLabel() : (RequestStatus::tryFrom((string) $state)?->getLabel() ?? (string) $state))
                    ->disabled(),
                TextInput::make('reason')
                    ->label('Alasan')
                    ->disabled(),
                TextInput::make('submitted_at')
                    ->label('Diajukan Pada')
                    ->disabled(),
            ]);
    }
}
