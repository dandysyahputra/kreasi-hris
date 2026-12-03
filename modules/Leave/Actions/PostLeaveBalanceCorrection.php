<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\DTOs\LeaveBalanceEntryData;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Contracts\LeaveTypeContract;

final class PostLeaveBalanceCorrection
{
    public function __construct(
        private readonly PostLeaveBalanceEntry $postEntry,
        private readonly EmployeeContract $employees,
        private readonly LeaveTypeContract $leaveTypes,
    ) {}

    public function handle(
        int $employeeId,
        int $leaveTypeId,
        float $amountDays,
        string $reason,
        string $discussedWith,
        int $actorUserId,
        UserRole $actorRole,
    ): LeaveBalanceEntry {
        if ($actorRole !== UserRole::SuperAdmin) {
            throw new \RuntimeException('Hanya Super Admin yang dapat melakukan koreksi saldo cuti.');
        }

        if ($amountDays === 0.0) {
            throw new \InvalidArgumentException('Jumlah hari koreksi tidak boleh nol.');
        }

        $reason = trim($reason);
        $discussedWith = trim($discussedWith);

        if ($reason === '') {
            throw new \InvalidArgumentException('Alasan koreksi wajib diisi.');
        }

        if ($discussedWith === '') {
            throw new \InvalidArgumentException('Nama pihak yang didiskusikan (discussed_with) wajib diisi.');
        }

        $entry = DB::transaction(function () use (
            $employeeId,
            $leaveTypeId,
            $amountDays,
            $reason,
            $discussedWith,
            $actorUserId,
        ): ?LeaveBalanceEntry {
            $employee = $this->employees->findById($employeeId);

            if ($employee === null) {
                throw new \InvalidArgumentException('Karyawan tidak ditemukan.');
            }

            if (! $employee->isActive) {
                throw new \InvalidArgumentException('Karyawan tidak aktif. Koreksi saldo dibatalkan.');
            }

            $leaveType = $this->leaveTypes->findActiveById($leaveTypeId);

            if ($leaveType === null) {
                throw new \InvalidArgumentException('Jenis cuti tidak aktif atau tidak ditemukan.');
            }

            $balanceBefore = LeaveBalanceEntry::query()
                ->where('employee_id', $employeeId)
                ->where('leave_type_id', $leaveTypeId)
                ->lockForUpdate()
                ->sum('amount_days');

            $balanceAfter = (float) $balanceBefore + $amountDays;

            if ($balanceAfter < 0.0) {
                throw new \InvalidArgumentException('Saldo tidak boleh negatif setelah koreksi.');
            }

            return $this->postEntry->handle(new LeaveBalanceEntryData(
                employeeId: $employeeId,
                leaveTypeId: $leaveTypeId,
                entryType: LeaveBalanceEntryType::Adjustment,
                amountDays: $amountDays,
                effectiveDate: CarbonImmutable::today(config('app.display_timezone')),
                referenceType: 'manual_correction',
                referenceId: (string) Str::uuid(),
                reason: $reason,
                actorUserId: $actorUserId,
                discussedWith: $discussedWith,
            ));
        });

        if ($entry === null) {
            throw new \RuntimeException('Koreksi saldo cuti gagal dicatat.');
        }

        return $entry;
    }
}
