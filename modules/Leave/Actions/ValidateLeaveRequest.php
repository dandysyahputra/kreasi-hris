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

        $unit = LeaveUnit::tryFrom($leaveType->unit);
        $dayCountMode = DayCountMode::tryFrom($leaveType->dayCountMode);

        if ($unit === null || $dayCountMode === null) {
            throw new UnexpectedValueException('Konfigurasi jenis cuti tidak dikenal.');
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

        if ($leaveType->quotaLimit !== null && $leaveType->quotaLimit > 0) {
            $period = QuotaPeriod::tryFrom((string) $leaveType->quotaPeriod);

            if ($period === null) {
                throw new UnexpectedValueException('Konfigurasi kuota tidak dikenal.');
            }

            if ($period === QuotaPeriod::Occurrence) {
                $quotaUsed = $this->requests->usedDays($data->employeeId, $data->leaveTypeId, $data->startDate, $data->startDate);

                if ($quotaUsed > 0.0) {
                    $errors['startDate'] = 'Jenis ini hanya boleh satu kejadian per hari.';
                }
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
}
