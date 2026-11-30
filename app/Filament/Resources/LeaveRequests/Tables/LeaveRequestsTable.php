<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveRequests\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\ApproveLeaveRequestData;
use Modules\Leave\DTOs\CancelLeaveRequestData;
use Modules\Leave\DTOs\RejectLeaveRequestData;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;

class LeaveRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('employee_id')
                    ->label('Karyawan ID')
                    ->sortable(),
                TextColumn::make('leave_type_id')
                    ->label('Jenis ID')
                    ->sortable(),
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
                Action::make('approve')
                    ->label('Setujui')
                    ->color('success')
                    ->icon('heroicon-o-check-circle')
                    ->visible(fn (LeaveRequest $record): bool => self::isSubmitted($record) && ! self::isOwnRequest($record))
                    ->action(function (LeaveRequest $record): void {
                        app(LeaveRequestContract::class)->approve(new ApproveLeaveRequestData(
                            requestId: (int) $record->getKey(),
                            actorUserId: (int) Auth::id(),
                            actorRole: self::actorRole(),
                            confirmationNote: null,
                        ));
                        Notification::make()->title('Pengajuan disetujui')->success()->send();
                    }),
                Action::make('approveOnBehalf')
                    ->label('Setujui Atas Nama Atasan')
                    ->color('success')
                    ->icon('heroicon-o-shield-check')
                    ->visible(fn (LeaveRequest $record): bool => self::isSubmitted($record) && ! self::isOwnRequest($record))
                    ->form([
                        Textarea::make('confirmation_note')
                            ->label('Catatan Konfirmasi Atasan')
                            ->required()
                            ->helperText('Wajib diisi kontak/saluran komunikasi dengan atasan.'),
                    ])
                    ->action(function (LeaveRequest $record, array $data): void {
                        app(LeaveRequestContract::class)->approve(new ApproveLeaveRequestData(
                            requestId: (int) $record->getKey(),
                            actorUserId: (int) Auth::id(),
                            actorRole: self::actorRole(),
                            confirmationNote: $data['confirmation_note'] ?? null,
                        ));
                        Notification::make()->title('Pengajuan disetujui atas nama atasan')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->color('danger')
                    ->icon('heroicon-o-x-circle')
                    ->visible(fn (LeaveRequest $record): bool => self::isSubmitted($record) && ! self::isOwnRequest($record))
                    ->form([
                        Textarea::make('reason')
                            ->label('Alasan Penolakan')
                            ->required(),
                    ])
                    ->action(function (LeaveRequest $record, array $data): void {
                        app(LeaveRequestContract::class)->reject(new RejectLeaveRequestData(
                            requestId: (int) $record->getKey(),
                            actorUserId: (int) Auth::id(),
                            actorRole: self::actorRole(),
                            reason: $data['reason'],
                            confirmationNote: null,
                        ));
                        Notification::make()->title('Pengajuan ditolak')->success()->send();
                    }),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->color('danger')
                    ->icon('heroicon-o-no-symbol')
                    ->visible(fn (LeaveRequest $record): bool => self::isSubmitted($record))
                    ->form([
                        Textarea::make('reason')
                            ->label('Alasan Pembatalan')
                            ->required(),
                    ])
                    ->action(function (LeaveRequest $record, array $data): void {
                        app(LeaveRequestContract::class)->cancel(new CancelLeaveRequestData(
                            requestId: (int) $record->getKey(),
                            actorUserId: (int) Auth::id(),
                            actorRole: self::actorRole(),
                            reason: $data['reason'],
                            confirmationNote: null,
                        ));
                        Notification::make()->title('Pengajuan dibatalkan')->success()->send();
                    }),
            ])
            ->defaultSort('id', 'desc');
    }

    private static function isSubmitted(LeaveRequest $record): bool
    {
        $status = $record->getAttribute('status');
        $enum = $status instanceof RequestStatus ? $status : RequestStatus::tryFrom((string) $status);

        return $enum === RequestStatus::Submitted;
    }

    private static function isOwnRequest(LeaveRequest $record): bool
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return false;
        }

        $employee = $user->employee;
        if ($employee === null) {
            return false;
        }

        return (int) $record->employee_id === (int) $employee->getKey();
    }

    private static function actorRole(): UserRole
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return UserRole::Admin;
        }

        $rawRole = $user->getAttribute('role');
        if ($rawRole instanceof UserRole) {
            return $rawRole;
        }

        return is_string($rawRole) ? UserRole::tryFrom($rawRole) ?? UserRole::Admin : UserRole::Admin;
    }
}
