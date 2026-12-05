<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\Contracts\LeaveDayCalculatorContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\DTOs\LeaveRequestPreviewData;
use Modules\Leave\DTOs\SubmitLeaveRequestData;
use Modules\Leave\Enums\AttachmentRequirement;
use Modules\Leave\Enums\DayCountMode;
use Modules\Leave\Enums\LeaveUnit;
use Modules\Leave\Enums\QuotaPeriod;
use UnexpectedValueException;

final class ValidateLeaveRequest
{
    public function __construct(
        private readonly LeaveTypeContract $leaveTypes,
        private readonly EmployeeContract $employees,
        private readonly LeaveBalanceContract $balances,
        private readonly LeaveDayCalculatorContract $dayCalculator,
        private readonly LeaveRequestRepository $requests,
    ) {}

    public function handle(SubmitLeaveRequestData $data): LeaveRequestPreviewData
    {
        $actor = $this->employees->findByUserId($data->actorUserId);

        if ($actor === null || ! $actor->isActive || $actor->id !== $data->employeeId) {
            return new LeaveRequestPreviewData(
                valid: false,
                days: 0.0,
                balanceBefore: null,
                balanceAfter: null,
                quotaUsed: null,
                quotaRemaining: null,
                errors: ['formError' => 'Pengajuan harus diajukan oleh pemilik profil karyawan yang aktif.'],
            );
        }

        $leaveType = $this->leaveTypes->findActiveById($data->leaveTypeId);

        if ($leaveType === null) {
            return new LeaveRequestPreviewData(
                valid: false,
                days: 0.0,
                balanceBefore: null,
                balanceAfter: null,
                quotaUsed: null,
                quotaRemaining: null,
                errors: ['leaveTypeId' => 'Jenis pengajuan tidak aktif.'],
            );
        }

        $employee = $this->employees->findById($data->employeeId);

        if ($employee === null) {
            return new LeaveRequestPreviewData(
                valid: false,
                days: 0.0,
                balanceBefore: null,
                balanceAfter: null,
                quotaUsed: null,
                quotaRemaining: null,
                errors: ['formError' => 'Karyawan tidak ditemukan.'],
            );
        }

        $quotaLimit = $leaveType->quotaLimit;
        $quotaPeriod = $leaveType->quotaPeriod === null
            ? null
            : QuotaPeriod::tryFrom($leaveType->quotaPeriod);

        if (($quotaLimit === null) !== ($leaveType->quotaPeriod === null)
            || ($quotaLimit !== null && ($quotaLimit <= 0 || $quotaPeriod === null))) {
            return $this->invalidConfigurationPreview('Jenis pengajuan ini sedang tidak dapat digunakan. Silakan hubungi admin.');
        }

        if ($leaveType->requiresArrivalTime && ! $this->isValidLatestArrivalTime($leaveType->latestArrivalTime)) {
            return $this->invalidConfigurationPreview('Jenis pengajuan ini sedang tidak dapat digunakan. Silakan hubungi admin.');
        }

        /** @var array<string, string> $errors */
        $errors = [];

        if ($data->endDate->lt($data->startDate)) {
            $errors['endDate'] = 'Tanggal akhir harus setelah atau sama dengan tanggal mulai.';

            return new LeaveRequestPreviewData(false, 0.0, null, null, null, null, $errors);
        }

        $today = CarbonImmutable::today(config('app.display_timezone'));

        if (! $leaveType->allowsBackdating && $data->startDate->lt($today)) {
            $errors['startDate'] = 'Pengajuan mundur tidak diizinkan untuk jenis ini.';
        }

        $daysUntilStart = $today->startOfDay()->diffInDays($data->startDate->startOfDay(), false);

        if ($data->startDate->startOfDay()->gte($today->startOfDay()) && $daysUntilStart < $leaveType->minNoticeDays) {
            $errors['startDate'] = "Pengajuan minimal H-{$leaveType->minNoticeDays}.";
        }

        if ($leaveType->minTenureMonths !== null && $leaveType->minTenureMonths > 0) {
            $joinDate = CarbonImmutable::parse($employee->joinDate);
            $minimumJoinDate = $joinDate->addMonthsNoOverflow($leaveType->minTenureMonths);

            if ($data->startDate->lt($minimumJoinDate)) {
                $errors['leaveTypeId'] = "Masa kerja minimal {$leaveType->minTenureMonths} bulan untuk jenis ini.";
            }
        }

        if ($leaveType->attachmentRequirement === AttachmentRequirement::Required->value && $data->attachmentDocumentId === null) {
            $errors['attachment'] = 'Lampiran wajib untuk jenis ini.';
        }

        $this->validateArrivalTime($leaveType->requiresArrivalTime, $leaveType->latestArrivalTime, $data->arrivalTime, $errors);
        $this->validateBackup($data, $leaveType, $employee, $errors);

        $unit = LeaveUnit::tryFrom($leaveType->unit);
        $dayCountMode = DayCountMode::tryFrom($leaveType->dayCountMode);

        if ($unit === null || $dayCountMode === null) {
            throw new UnexpectedValueException('Jenis pengajuan ini sedang tidak dapat digunakan. Silakan hubungi admin.');
        }

        if ($unit === LeaveUnit::Occurrence && ! $data->startDate->equalTo($data->endDate)) {
            $errors['endDate'] = 'Izin berbasis kejadian harus diajukan untuk satu tanggal.';
        }

        $days = $unit === LeaveUnit::Occurrence
            ? 1.0
            : $this->dayCalculator->calculate($data->startDate, $data->endDate, $dayCountMode)->days;

        if ($days <= 0.0) {
            $errors['endDate'] = 'Rentang tanggal tidak valid.';
        }

        $balanceBefore = null;
        $balanceAfter = null;

        if ($leaveType->deductsBalance) {
            $balanceBefore = $this->balances->balanceFor($data->employeeId, $data->leaveTypeId);
            $balanceAfter = $balanceBefore - $days;

            if ($balanceBefore < $days) {
                $errors['formError'] = 'Saldo cuti tidak mencukupi.';
            }
        }

        $quotaUsed = null;
        $quotaRemaining = null;

        $occurrenceUsed = $unit === LeaveUnit::Occurrence
            ? $this->requests->usedDays($data->employeeId, $data->leaveTypeId, $data->startDate, $data->startDate)
            : null;

        if ($occurrenceUsed !== null && $occurrenceUsed > 0.0) {
            $errors['startDate'] = 'Jenis ini hanya boleh satu kejadian per hari.';
        }

        if ($leaveType->quotaLimit !== null && $quotaPeriod !== null) {
            $period = $quotaPeriod;
            if ($period === QuotaPeriod::Occurrence) {
                $quotaUsed = $occurrenceUsed ?? 0.0;
            } else {
                $windowStart = $period === QuotaPeriod::Month
                    ? $data->startDate->startOfMonth()
                    : $data->startDate->startOfYear();
                $windowEnd = $period === QuotaPeriod::Month
                    ? $data->startDate->endOfMonth()
                    : $data->startDate->endOfYear();

                $quotaUsed = $this->requests->usedDays($data->employeeId, $data->leaveTypeId, $windowStart, $windowEnd);
            }

            $quotaRemaining = max(0.0, (float) $leaveType->quotaLimit - $quotaUsed - $days);

            if ($quotaUsed + $days > $leaveType->quotaLimit) {
                $errors['formError'] = 'Kuota jenis ini tidak mencukupi.';
            }
        }

        if ($this->requests->hasOverlap($data->employeeId, $data->startDate, $data->endDate)) {
            $errors['formError'] = 'Pengajuan bertabrakan dengan pengajuan lain.';
        }

        return new LeaveRequestPreviewData(
            valid: $errors === [],
            days: $days,
            balanceBefore: $balanceBefore,
            balanceAfter: $balanceAfter,
            quotaUsed: $quotaUsed,
            quotaRemaining: $quotaRemaining,
            errors: $errors,
        );
    }

    private function invalidConfigurationPreview(string $message): LeaveRequestPreviewData
    {
        return new LeaveRequestPreviewData(
            valid: false,
            days: 0.0,
            balanceBefore: null,
            balanceAfter: null,
            quotaUsed: null,
            quotaRemaining: null,
            errors: ['leaveTypeId' => $message],
        );
    }

    private function isValidLatestArrivalTime(?string $time): bool
    {
        if ($time === null || ! preg_match('/^(?<hour>[01]\d|2[0-3]):(?<minute>[0-5]\d)(?::(?<second>[0-5]\d))?$/D', trim($time), $matches, PREG_UNMATCHED_AS_NULL)) {
            return false;
        }

        $normalizedTime = $matches['hour'].':'.$matches['minute'];

        return strcmp($normalizedTime, '12:00') <= 0
            && (! isset($matches['second']) || $matches['second'] === '00');
    }

    /**
     * @param  array<string, string>  $errors
     */
    private function validateArrivalTime(
        bool $required,
        ?string $latestArrivalTime,
        ?string $arrivalTime,
        array &$errors,
    ): void {
        if (! $required && $arrivalTime === null) {
            return;
        }

        $rawArrivalTime = $arrivalTime !== null ? trim($arrivalTime) : '';
        $normalizedArrivalTime = $this->normalizeTime($rawArrivalTime);

        if ($rawArrivalTime === '') {
            if ($required) {
                $errors['arrivalTime'] = 'Jam tiba wajib diisi untuk jenis ini.';
            }

            return;
        }

        if ($normalizedArrivalTime === null) {
            $errors['arrivalTime'] = 'Format jam tiba tidak valid.';

            return;
        }

        $normalizedLatestTime = $this->normalizeTime($latestArrivalTime);

        if ($normalizedLatestTime !== null && strcmp($normalizedArrivalTime, $normalizedLatestTime) > 0) {
            $errors['arrivalTime'] = "Jam tiba paling lambat {$normalizedLatestTime}.";
        }
    }

    private function normalizeTime(?string $time): ?string
    {
        if ($time === null) {
            return null;
        }

        $value = substr(trim($time), 0, 5);

        if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value)) {
            return null;
        }

        return $value;
    }

    /**
     * Validate backup designation per B3/B4 rules.
     */
    private function validateBackup(
        SubmitLeaveRequestData $data,
        object $leaveType,
        object $employee,
        array &$errors,
    ): void {
        if (! $leaveType->requiresBackup) {
            return;
        }

        $isApproverBackup = (bool) ($data->backupIsApprover ?? false);
        $backupEmployeeId = $data->backupEmployeeId ?? null;

        if (! $isApproverBackup && $backupEmployeeId === null) {
            $errors['backupEmployeeId'] = 'Pengganti wajib dipilih untuk jenis cuti ini.';

            return;
        }

        if ($isApproverBackup && $backupEmployeeId !== null) {
            $errors['backupIsApprover'] = 'Pilih rekan kerja sebagai pengganti atau pilih atasan langsung.';
            $errors['backupEmployeeId'] = 'Pilih rekan kerja sebagai pengganti atau pilih atasan langsung.';

            return;
        }

        if ($isApproverBackup) {
            $eligible = $this->employees->eligibleBackupsFor($employee->id);
            if (count($eligible) > 0) {
                $errors['backupIsApprover'] = 'Ada rekan kerja yang tersedia sebagai pengganti. Silakan pilih salah satu.';
            }

            return;
        }

        if (! $this->employees->isEligibleBackup($employee->id, $backupEmployeeId)) {
            $candidate = $this->employees->findById($backupEmployeeId);
            $name = $candidate !== null ? $candidate->name : 'Karyawan tersebut';

            if ($backupEmployeeId === $employee->id) {
                $errors['backupEmployeeId'] = 'Anda tidak dapat menjadi pengganti sendiri.';
            } elseif ($candidate === null || ! $candidate->isActive) {
                $errors['backupEmployeeId'] = "$name sedang tidak aktif.";
            } else {
                $errors['backupEmployeeId'] = "$name bukan anggota tim Anda.";
            }

            return;
        }

        if ($this->requests->hasOverlap($backupEmployeeId, $data->startDate, $data->endDate)) {
            $candidate = $this->employees->findById($backupEmployeeId);
            $name = $candidate !== null ? $candidate->name : 'Karyawan tersebut';
            $errors['backupEmployeeId'] = "$name sedang tidak tersedia pada tanggal tersebut.";

            return;
        }

        if ($this->requests->isBackupCommittedForOverlap($backupEmployeeId, $data->startDate, $data->endDate)) {
            $candidate = $this->employees->findById($backupEmployeeId);
            $name = $candidate !== null ? $candidate->name : 'Karyawan tersebut';
            $errors['backupEmployeeId'] = "$name sudah menjadi pengganti pada pengajuan lain di tanggal tersebut.";
        }
    }
}
