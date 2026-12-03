<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveEntitlementRules\Pages;

use App\Filament\Resources\LeaveEntitlementRules\LeaveEntitlementRuleResource;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\AnnualEntitlementContract;
use Modules\Leave\DTOs\AnnualEntitlementPreviewData;

class ListLeaveEntitlementRules extends ListRecords
{
    protected static string $resource = LeaveEntitlementRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('previewAnnualGrant')
                ->label('Pratinjau Grant Tahunan')
                ->visible(fn (): bool => $this->isSuperAdmin())
                ->requiresConfirmation()
                ->modalHeading('Pratinjau grant hak cuti tahunan')
                ->modalDescription(function (AnnualEntitlementContract $entitlements): string {
                    $this->ensureSuperAdmin();

                    return $this->previewSummary($entitlements->preview($this->asOfDate()));
                })
                ->modalSubmitActionLabel('Tutup')
                ->action(function (AnnualEntitlementContract $entitlements): void {
                    $this->ensureSuperAdmin();
                    $preview = $entitlements->preview($this->asOfDate());
                    $notification = Notification::make()
                        ->title($preview->available ? 'Pratinjau grant selesai' : 'Pratinjau grant tidak tersedia')
                        ->body($this->previewSummary($preview));

                    if ($preview->available) {
                        $notification->info()->send();

                        return;
                    }

                    $notification->danger()->send();
                }),
            Action::make('runAnnualGrant')
                ->label('Jalankan Grant Tahunan')
                ->color('success')
                ->visible(fn (): bool => $this->isSuperAdmin())
                ->requiresConfirmation()
                ->modalHeading('Jalankan grant hak cuti tahunan')
                ->modalDescription('Sistem akan mencatat grant yang belum pernah diberikan untuk siklus masa kerja saat ini.')
                ->modalSubmitActionLabel('Jalankan grant')
                ->action(function (AnnualEntitlementContract $entitlements): void {
                    $this->ensureSuperAdmin();
                    $userId = auth()->id();
                    $result = $entitlements->run(
                        $this->asOfDate(),
                        $userId === null ? null : (int) $userId,
                    );

                    $notification = Notification::make()
                        ->title($result->available ? 'Proses grant selesai' : 'Grant tidak dapat diproses');

                    if (! $result->available) {
                        $notification
                            ->body($result->message ?? 'Grant cuti tahunan belum dapat diproses.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $body = $result->grantedEmployeeCount === 0
                        ? 'Tidak ada grant baru.'
                        : sprintf(
                            '%d karyawan menerima total %s hari.',
                            $result->grantedEmployeeCount,
                            number_format($result->totalGrantedDays, 2, ',', '.'),
                        );

                    $notification->body($body)->success()->send();
                }),
        ];
    }

    private function isSuperAdmin(): bool
    {
        $role = auth()->user()?->getAttribute('role');

        return $role === UserRole::SuperAdmin || $role === UserRole::SuperAdmin->value;
    }

    private function ensureSuperAdmin(): void
    {
        abort_unless($this->isSuperAdmin(), 403);
    }

    private function previewSummary(AnnualEntitlementPreviewData $preview): string
    {
        if (! $preview->available) {
            return $preview->message ?? 'Grant cuti tahunan belum dapat diproses.';
        }

        return sprintf(
            '%d karyawan akan menerima total hak cuti %s hari.',
            $preview->eligibleEmployeeCount,
            number_format($preview->totalEntitlementDays, 2, ',', '.'),
        );
    }

    private function asOfDate(): CarbonImmutable
    {
        return CarbonImmutable::today((string) config('app.display_timezone'));
    }
}
