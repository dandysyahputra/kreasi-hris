<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\DTOs\LeaveBalanceEntryData;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveType;

final class GrantAnnualEntitlement
{
    public function __construct(
        private readonly PostLeaveBalanceEntry $postEntry,
        private readonly LeaveBalanceContract $balances,
        private readonly ResolveAnnualEntitlementGrant $resolver,
    ) {}

    public function handle(int $employeeId, CarbonImmutable $joinDate, LeaveType $leaveType, CarbonImmutable $asOfDate, ?int $actorUserId = null): ?LeaveBalanceEntry
    {
        $grant = $this->resolver->handle($leaveType, $joinDate, $asOfDate);

        if ($grant === null) {
            return null;
        }

        $entitlementDays = $grant['entitlementDays'];
        $referenceId = $grant['referenceId'];

        return DB::transaction(function () use ($employeeId, $leaveType, $asOfDate, $actorUserId, $entitlementDays, $referenceId): ?LeaveBalanceEntry {
            $accrualExists = LeaveBalanceEntry::query()
                ->where('employee_id', $employeeId)
                ->where('leave_type_id', (int) $leaveType->getKey())
                ->where('entry_type', LeaveBalanceEntryType::Accrual)
                ->where('reference_type', 'entitlement_rule')
                ->where('reference_id', $referenceId)
                ->lockForUpdate()
                ->exists();

            if ($accrualExists) {
                return null;
            }

            $balance = $this->balances->balanceFor($employeeId, (int) $leaveType->getKey());

            if ($balance > 0.0) {
                $this->postEntry->handle(new LeaveBalanceEntryData(
                    employeeId: $employeeId,
                    leaveTypeId: (int) $leaveType->getKey(),
                    entryType: LeaveBalanceEntryType::Expiry,
                    amountDays: -$balance,
                    effectiveDate: $asOfDate,
                    referenceType: 'entitlement_rule',
                    referenceId: $referenceId.':expiry',
                    reason: 'Saldo lama kedaluwarsa sebelum hak cuti baru.',
                    actorUserId: $actorUserId,
                ));
            }

            return $this->postEntry->handle(new LeaveBalanceEntryData(
                employeeId: $employeeId,
                leaveTypeId: (int) $leaveType->getKey(),
                entryType: LeaveBalanceEntryType::Accrual,
                amountDays: $entitlementDays,
                effectiveDate: $asOfDate,
                referenceType: 'entitlement_rule',
                referenceId: $referenceId,
                reason: 'Grant hak cuti berdasarkan masa kerja.',
                actorUserId: $actorUserId,
            ));
        });
    }
}
