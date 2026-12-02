<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Actions\GetEmployeeDashboardSummary;
use App\DTOs\EmployeeDashboardSummary;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\Enums\RequestStatus;

final class Beranda extends Component
{
    private ?EmployeeDashboardSummary $dashboardSummary = null;

    public function mount(): void
    {
        $user = Auth::user();

        if ($user instanceof User && $user->isAdmin()) {
            $this->redirect('/admin');
        }
    }

    #[Computed]
    public function summary(): EmployeeDashboardSummary
    {
        return $this->resolveSummary();
    }

    #[Computed]
    public function canApprove(): bool
    {
        $employeeId = $this->resolveSummary()->employeeId;

        return $employeeId !== null
            && app(EmployeeContract::class)->hasDirectReports($employeeId);
    }

    /**
     * @return list<array{label: string, description: string, href: string, icon: string}>
     */
    #[Computed]
    public function quickActions(): array
    {
        return [
            [
                'label' => 'Ajukan Cuti',
                'description' => 'Cuti tahunan dan cuti khusus.',
                'href' => route('leave-requests.create'),
                'icon' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
            ],
            [
                'label' => 'Ajukan Izin/Sakit',
                'description' => 'Sakit atau datang terlambat.',
                'href' => route('leave-requests.create'),
                'icon' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
            ],
            [
                'label' => 'Riwayat Pengajuan',
                'description' => 'Lihat seluruh pengajuan Anda.',
                'href' => route('leave-requests.index'),
                'icon' => 'M3 12a9 9 0 1 0 2.64-6.36M3 4v5h5',
            ],
        ];
    }

    /**
     * @return list<array{id: int, leaveTypeName: string, period: string, daysLabel: string, statusLabel: string, statusClasses: string}>
     */
    #[Computed]
    public function recentRequests(): array
    {
        return array_map(function (LeaveRequestData $request): array {
            return [
                'id' => $request->id,
                'leaveTypeName' => $request->leaveTypeName ?? 'Pengajuan',
                'period' => $request->startDate->format('d M Y').' – '.$request->endDate->format('d M Y'),
                'daysLabel' => number_format((float) $request->days, 1).' hari',
                'statusLabel' => $request->status->getLabel(),
                'statusClasses' => $this->statusBadgeClasses($request->status),
            ];
        }, $this->resolveSummary()->recentRequests);
    }

    public function render(): View
    {
        return view('livewire.beranda');
    }

    private function resolveSummary(): EmployeeDashboardSummary
    {
        return $this->dashboardSummary ??= app(GetEmployeeDashboardSummary::class)->handle();
    }

    private function statusBadgeClasses(RequestStatus $status): string
    {
        return match ($status) {
            RequestStatus::Approved => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            RequestStatus::Rejected => 'bg-red-50 text-red-700 ring-red-600/20',
            RequestStatus::Submitted => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            RequestStatus::Cancelled, RequestStatus::Draft => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        };
    }
}
