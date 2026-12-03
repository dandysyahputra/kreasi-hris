<?php

declare(strict_types=1);

namespace App\Filament\Resources\Employees\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Modules\Employee\Models\Employee;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Akun Pengguna')
                    ->default(function (): ?int {
                        $userId = filter_var(request()->query('user_id'), FILTER_VALIDATE_INT);

                        return is_int($userId) && $userId > 0 ? $userId : null;
                    })
                    ->relationship(
                        'user',
                        'name',
                        modifyQueryUsing: fn ($query, ?Employee $record) => $query
                            ->whereDoesntHave('employee', fn ($employeeQuery) => $employeeQuery
                                ->when($record !== null, fn ($q) => $q->whereKeyNot($record->getKey())))
                            ->orderBy('name'),
                    )
                    ->searchable()
                    ->preload()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->helperText('Pilih akun pengguna yang belum memiliki data karyawan.'),
                DatePicker::make('join_date')
                    ->label('Tanggal Masuk')
                    ->required()
                    ->native(false)
                    ->maxDate(now()),
                Select::make('approver_id')
                    ->label('Atasan / Penanggung Jawab')
                    ->options(fn (?Employee $record): array => Employee::query()
                        ->where('is_active', true)
                        ->when($record !== null, fn ($query) => $query->whereKeyNot($record->getKey()))
                        ->with('user:id,name')
                        ->get()
                        ->mapWithKeys(fn (Employee $employee): array => [
                            $employee->id => $employee->user?->getAttribute('name') ?? "Karyawan #{$employee->id}",
                        ])
                        ->all())
                    ->searchable()
                    ->native(false)
                    ->nullable()
                    ->helperText('Kosongkan untuk pimpinan tertinggi.'),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->required(),
            ]);
    }
}
