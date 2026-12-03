<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Actions\GetLeaveDashboardSummary;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class LeaveRequestSummaryWidget extends BaseWidget
{
    protected ?string $heading = 'Ringkasan perusahaan';

    protected ?string $description = 'Pengajuan, karyawan aktif, dan saldo cuti tahunan';

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $summary = app(GetLeaveDashboardSummary::class)->handle();

        return [
            Stat::make('Total diajukan', (string) $summary->submittedTotal)
                ->description('Data seluruh pengajuan')
                ->color('primary'),
            Stat::make('Menunggu persetujuan', (string) $summary->waitingApproval)
                ->description('Pengajuan yang belum diputuskan')
                ->color('warning'),
            Stat::make('Disetujui', (string) $summary->approved)
                ->description('Keputusan akhir')
                ->color('success'),
            Stat::make('Ditolak', (string) $summary->rejected)
                ->description('Keputusan akhir')
                ->color('danger'),
            Stat::make('Karyawan aktif', (string) $summary->activeEmployeeCount)
                ->description('Status kepegawaian aktif')
                ->color('primary'),
            Stat::make(
                'Saldo cuti tahunan perusahaan',
                number_format($summary->annualLeaveBalance, 2, ',', '.').' hari',
            )
                ->description('Total saldo seluruh karyawan aktif')
                ->color('primary'),
        ];
    }
}
