<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveTypes\Schemas;

use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Modules\Leave\Enums\AttachmentRequirement;
use Modules\Leave\Enums\DayCountMode;
use Modules\Leave\Enums\LeaveUnit;
use Modules\Leave\Enums\QuotaPeriod;

class LeaveTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode')
                    ->required()
                    ->maxLength(64)
                    ->unique(ignoreRecord: true)
                    ->helperText('Kode unik, mis. ANNUAL_LEAVE.'),
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255),
                Select::make('unit')
                    ->label('Satuan')
                    ->options(LeaveUnit::class)
                    ->required()
                    ->native(false),
                Select::make('day_count_mode')
                    ->label('Cara Hitung')
                    ->options(DayCountMode::class)
                    ->required()
                    ->native(false),
                Select::make('attachment_requirement')
                    ->label('Lampiran')
                    ->options(AttachmentRequirement::class)
                    ->required()
                    ->default(AttachmentRequirement::None->value)
                    ->native(false),
                TextInput::make('min_notice_days')
                    ->label('Minimal Pengajuan (H-)')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('min_tenure_months')
                    ->label('Minimal Masa Kerja (Bulan)')
                    ->numeric()
                    ->minValue(0)
                    ->nullable()
                    ->helperText('Kosongkan jika tidak ada batas masa kerja.'),
                Toggle::make('requires_arrival_time')
                    ->label('Wajib Jam Tiba')
                    ->default(false)
                    ->live(),
                Toggle::make('requires_backup')
                    ->label('Wajib Menunjuk Pengganti')
                    ->default(false)
                    ->helperText('Aktifkan agar formulir pengajuan jenis ini meminta karyawan pengganti.'),
                TimePicker::make('latest_arrival_time')
                    ->label('Jam Tiba Maksimal')
                    ->format('H:i')
                    ->seconds(false)
                    ->native(false)
                    ->nullable()
                    ->required(fn (Get $get): bool => (bool) $get('requires_arrival_time'))
                    ->rules(fn (): array => [
                        function (string $attribute, mixed $value, Closure $fail): void {
                            if ($value === null || $value === '') {
                                return;
                            }

                            if (! is_string($value) || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D', $value)) {
                                $fail('Masukkan jam tiba maksimal dengan format jam dan menit yang benar.');

                                return;
                            }

                            $normalizedTime = strlen($value) === 5 ? $value.':00' : $value;

                            if (strcmp($normalizedTime, '12:00:00') > 0) {
                                $fail('Jam tiba maksimal tidak boleh melewati pukul 12:00.');
                            }
                        },
                    ])
                    ->visible(fn (Get $get): bool => (bool) $get('requires_arrival_time')),
                TextInput::make('quota_limit')
                    ->label('Batas Kuota')
                    ->numeric()
                    ->minValue(1)
                    ->nullable()
                    ->required(fn (Get $get): bool => filled($get('quota_period')))
                    ->helperText('Kosongkan jika tidak ada batas kuota.'),
                Select::make('quota_period')
                    ->label('Periode Kuota')
                    ->options(QuotaPeriod::class)
                    ->native(false)
                    ->nullable()
                    ->required(fn (Get $get): bool => filled($get('quota_limit'))),
                Toggle::make('deducts_balance')
                    ->label('Memotong Saldo Cuti')
                    ->default(false),
                Toggle::make('allows_backdating')
                    ->label('Boleh Mundur (Backdate)')
                    ->default(false),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->required(),
            ]);
    }
}
