<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveRequests\Actions;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\ApproveLeaveRequestData;
use Modules\Leave\DTOs\CancelLeaveRequestData;
use Modules\Leave\DTOs\RejectLeaveRequestData;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;

final class LeaveRequestDecisionActions
{
    /**
     * @return list<Action>
     */
    public static function make(): array
    {
        return [
            Action::make('approve')
                ->label('Setujui')
                ->color('success')
                ->icon('heroicon-o-check-circle')
                ->visible(fn (LeaveRequest $record): bool => self::canDecide($record) && self::isSubmitted($record))
                ->form(fn (LeaveRequest $record): array => array_merge([
                    Textarea::make('reason')
                        ->label('Catatan Persetujuan')
                        ->required()
                        ->minLength(5)
                        ->helperText('Wajib diisi minimal 5 karakter.'),
                ], self::confirmationNoteFields($record)))
                ->action(function (LeaveRequest $record, array $data): void {
                    app(LeaveRequestContract::class)->approve(new ApproveLeaveRequestData(
                        requestId: (int) $record->getKey(),
                        actorUserId: (int) Auth::id(),
                        actorRole: self::actorRole(),
                        confirmationNote: $data['confirmation_note'] ?? null,
                        reason: $data['reason'],
                    ));
                    Notification::make()->title('Pengajuan disetujui')->success()->send();
                }),
            Action::make('reject')
                ->label('Tolak')
                ->color('danger')
                ->icon('heroicon-o-x-circle')
                ->visible(fn (LeaveRequest $record): bool => self::canDecide($record) && self::isSubmitted($record))
                ->form(function (LeaveRequest $record): array {
                    return array_merge([
                        Textarea::make('reason')
                            ->label('Alasan Penolakan')
                            ->required(),
                    ], self::confirmationNoteFields($record));
                })
                ->action(function (LeaveRequest $record, array $data): void {
                    app(LeaveRequestContract::class)->reject(new RejectLeaveRequestData(
                        requestId: (int) $record->getKey(),
                        actorUserId: (int) Auth::id(),
                        actorRole: self::actorRole(),
                        reason: $data['reason'],
                        confirmationNote: $data['confirmation_note'] ?? null,
                    ));
                    Notification::make()->title('Pengajuan ditolak')->success()->send();
                }),
            Action::make('cancel')
                ->label('Batalkan')
                ->color('danger')
                ->icon('heroicon-o-no-symbol')
                ->visible(fn (LeaveRequest $record): bool => self::canCancel($record))
                ->form(function (LeaveRequest $record): array {
                    return array_merge([
                        Textarea::make('reason')
                            ->label('Alasan Pembatalan')
                            ->required(),
                    ], self::confirmationNoteFields($record));
                })
                ->action(function (LeaveRequest $record, array $data): void {
                    app(LeaveRequestContract::class)->cancel(new CancelLeaveRequestData(
                        requestId: (int) $record->getKey(),
                        actorUserId: (int) Auth::id(),
                        actorRole: self::actorRole(),
                        reason: $data['reason'],
                        confirmationNote: $data['confirmation_note'] ?? null,
                    ));
                    Notification::make()->title('Pengajuan dibatalkan')->success()->send();
                }),
        ];
    }

    private static function canDecide(LeaveRequest $record): bool
    {
        return app(LeaveRequestContract::class)
            ->decisionEligibility((int) $record->getKey(), (int) Auth::id(), self::actorRole())
            ->canDecide;
    }

    private static function canCancel(LeaveRequest $record): bool
    {
        return app(LeaveRequestContract::class)
            ->decisionEligibility((int) $record->getKey(), (int) Auth::id(), self::actorRole())
            ->canCancel;
    }

    /**
     * @return list<Textarea>
     */
    private static function confirmationNoteFields(LeaveRequest $record): array
    {
        $eligibility = app(LeaveRequestContract::class)
            ->decisionEligibility((int) $record->getKey(), (int) Auth::id(), self::actorRole());

        if (! $eligibility->requiresOnBehalfNote) {
            return [];
        }

        return [
            Textarea::make('confirmation_note')
                ->label('Catatan Konfirmasi Atasan')
                ->required()
                ->helperText('Wajib diisi saat memproses atas nama atasan.'),
        ];
    }

    private static function isSubmitted(LeaveRequest $record): bool
    {
        $status = $record->getAttribute('status');
        $status = $status instanceof RequestStatus ? $status : RequestStatus::tryFrom((string) $status);

        return $status === RequestStatus::Submitted;
    }

    private static function actorRole(): UserRole
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return UserRole::Admin;
        }

        $role = $user->getAttribute('role');

        if ($role instanceof UserRole) {
            return $role;
        }

        return is_string($role) ? UserRole::tryFrom($role) ?? UserRole::Admin : UserRole::Admin;
    }
}
