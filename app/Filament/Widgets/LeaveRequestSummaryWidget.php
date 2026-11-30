<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Actions\GetLeaveDashboardSummary;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class LeaveRequestSummaryWidget extends BaseWidget
{
    protected ?string $heading = 'Ringkasan pengajuan';

    protected ?string $description = 'Seluruh karyawan';

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $summary = app(GetLeaveDashboardSummary::class)->handle();

        return [
            Stat::make('Total diajukan', (string) $summary->submittedTotal)
                ->description('Semua status setelah draf')
                ->color('primary'),
            Stat::make('Menunggu', (string) $summary->waitingApproval)
                ->description('Belum diputuskan')
                ->color('warning'),
            Stat::make('Disetujui', (string) $summary->approved)
                ->description('Keputusan akhir')
                ->color('success'),
            Stat::make('Ditolak', (string) $summary->rejected)
                ->description('Keputusan akhir')
                ->color('danger'),
            Stat::make(
                'Saldo cuti tahunan',
                $summary->annualLeaveBalance === null ? '—' : number_format($summary->annualLeaveBalance, 0, ',', '.').' hari',
            )
                ->description($summary->annualLeaveBalance === null ? 'Profil karyawan tidak ditemukan' : 'Saldo Anda saat ini')
                ->color('primary'),
        ];
    }
}
