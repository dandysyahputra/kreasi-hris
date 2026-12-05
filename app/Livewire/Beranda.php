<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Actions\GetEmployeeDashboardSummary;
use App\DTOs\EmployeeDashboardSummary;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Ai\Contracts\AiLeaveRequestPrefillContract;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\DTOs\BackupAssignmentData;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\DTOs\RespondToBackupRequestData;
use Modules\Leave\Enums\BackupStatus;
use Modules\Leave\Enums\RequestStatus;

final class Beranda extends Component
{
    private ?EmployeeDashboardSummary $dashboardSummary = null;

    public string $aiMessage = '';

    public ?string $aiError = null;

    public ?string $aiSuggestionMessage = null;

    public bool $backupResponseModalOpen = false;

    #[Locked]
    public ?int $backupResponseRequestId = null;

    public bool $backupResponseAccept = true;

    public ?string $backupResponseError = null;

    public ?string $backupResponseStatus = null;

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

    #[Computed]
    public function pendingApprovalCount(): int
    {
        return $this->resolveSummary()->pendingApprovalCount;
    }

    #[Computed]
    public function pendingBackupCount(): int
    {
        return count($this->pendingBackupAssignments);
    }

    /**
     * @return list<BackupAssignmentData>
     */
    #[Computed]
    public function pendingBackupAssignments(): array
    {
        $userId = Auth::id();

        if ($userId === null || $this->resolveSummary()->employeeId === null) {
            return [];
        }

        return array_values(array_filter(
            app(LeaveRequestContract::class)->backupAssignmentsFor((int) $userId),
            static fn (BackupAssignmentData $assignment): bool => $assignment->backupStatus === BackupStatus::Pending->value,
        ));
    }

    public function openBackupResponseModal(int $requestId, bool $accept): void
    {
        $this->backupResponseError = null;
        $this->backupResponseStatus = null;

        foreach ($this->pendingBackupAssignments as $assignment) {
            if ($assignment->requestId === $requestId) {
                $this->backupResponseRequestId = $requestId;
                $this->backupResponseAccept = $accept;
                $this->backupResponseModalOpen = true;

                return;
            }
        }

        $this->backupResponseModalOpen = false;
        $this->backupResponseRequestId = null;
        $this->backupResponseError = 'Permintaan pengganti tidak ditemukan atau sudah ditanggapi.';
    }

    public function closeBackupResponseModal(): void
    {
        $this->backupResponseModalOpen = false;
        $this->backupResponseRequestId = null;
    }

    public function respondToBackup(): void
    {
        $userId = Auth::id();
        $requestId = $this->backupResponseRequestId;

        abort_if($userId === null, 403);

        if ($requestId === null) {
            $this->backupResponseError = 'Pilih permintaan pengganti yang akan ditanggapi.';

            return;
        }

        try {
            app(LeaveRequestContract::class)->respondToBackup(new RespondToBackupRequestData(
                requestId: $requestId,
                actorUserId: (int) $userId,
                accept: $this->backupResponseAccept,
                note: null,
            ));
        } catch (InvalidArgumentException $exception) {
            $this->backupResponseError = $exception->getMessage();

            return;
        }

        unset($this->pendingBackupAssignments);
        $this->backupResponseStatus = $this->backupResponseAccept
            ? 'Permintaan pengganti diterima.'
            : 'Permintaan pengganti ditolak.';
        $this->backupResponseError = null;
        $this->closeBackupResponseModal();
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

    public function prefillFromAi(): void
    {
        $this->aiError = null;
        $this->aiSuggestionMessage = null;

        $message = trim($this->aiMessage);

        if ($message === '') {
            $this->aiError = 'Tuliskan jenis dan tanggal pengajuan.';

            return;
        }

        $userId = (int) Auth::id();
        $throttleKey = 'ai-prefill:'.$userId.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $this->aiError = 'Anda sudah mengirim banyak pesan. Coba lagi dalam '.RateLimiter::availableIn($throttleKey).' detik.';

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        try {
            $activeLeaveTypes = app(LeaveTypeContract::class)->activeTypes();
            $availableLeaveTypes = array_map(
                static fn (LeaveTypeData $leaveType): array => [
                    'code' => $leaveType->code,
                    'name' => $leaveType->name,
                ],
                $activeLeaveTypes,
            );

            $suggestion = app(AiLeaveRequestPrefillContract::class)->prefill(
                $message,
                CarbonImmutable::today((string) config('app.display_timezone'))->toDateString(),
                $availableLeaveTypes,
            );
        } catch (\Throwable $exception) {
            report($exception);
            $this->aiError = 'Saran AI belum tersedia. Isi formulir secara manual.';

            return;
        }

        $leaveTypeId = null;

        if ($suggestion->leaveTypeCode !== null) {
            foreach ($activeLeaveTypes as $leaveType) {
                if ($leaveType->code === $suggestion->leaveTypeCode) {
                    $leaveTypeId = $leaveType->id;

                    break;
                }
            }
        }

        if ($leaveTypeId === null && $suggestion->startDate === null) {
            $this->aiError = 'Saran belum bisa digunakan. Lengkapi formulir secara manual.';

            return;
        }

        $startDate = $suggestion->startDate;
        $endDate = $suggestion->endDate ?? $startDate;

        if ($startDate !== null) {
            $start = CarbonImmutable::createFromFormat('!Y-m-d', $startDate);
            $end = $endDate !== null ? CarbonImmutable::createFromFormat('!Y-m-d', $endDate) : null;

            if (! $start instanceof CarbonImmutable
                || $start->toDateString() !== $startDate
                || ($end !== null && (! $end instanceof CarbonImmutable
                    || $end->toDateString() !== $endDate
                    || $end->lt($start)))) {
                $this->aiError = 'Tanggal dari saran belum dapat digunakan. Periksa tanggalnya atau isi formulir secara manual.';

                return;
            }
        }

        if ($suggestion->arrivalTime !== null
            && ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $suggestion->arrivalTime)) {
            $this->aiError = 'Jam tiba dari saran belum dapat digunakan. Isi jam tiba secara manual.';

            return;
        }

        session()->flash('ai_prefill', [
            'leaveTypeId' => $leaveTypeId,
            'leaveTypeCode' => $suggestion->leaveTypeCode,
            'startDate' => $suggestion->startDate,
            'endDate' => $suggestion->endDate ?? $suggestion->startDate,
            'arrivalTime' => $suggestion->arrivalTime,
        ]);

        $this->aiSuggestionMessage = 'Saran telah disiapkan. Periksa dan konfirmasi di formulir.';
        $this->redirect(route('leave-requests.create'));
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
