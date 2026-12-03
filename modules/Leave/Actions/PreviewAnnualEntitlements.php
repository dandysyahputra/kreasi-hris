<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Modules\Leave\DTOs\AnnualEntitlementPreviewData;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveBalanceEntry;

final class PreviewAnnualEntitlements
{
    public function __construct(private readonly FindAnnualEntitlementCandidates $candidates) {}

    public function handle(CarbonImmutable $asOfDate): AnnualEntitlementPreviewData
    {
        $candidateData = $this->candidates->handle($asOfDate);

        if ($candidateData === null) {
            return new AnnualEntitlementPreviewData(
                available: false,
                eligibleEmployeeCount: 0,
                totalEntitlementDays: 0.0,
                message: 'Jenis cuti tahunan yang memotong saldo belum dikonfigurasi.',
            );
        }

        $grants = $candidateData['grants'];
        $existingEntries = $grants === []
            ? collect()
            : LeaveBalanceEntry::query()
                ->where('leave_type_id', (int) $candidateData['leaveType']->getKey())
                ->where('entry_type', LeaveBalanceEntryType::Accrual)
                ->where('reference_type', 'entitlement_rule')
                ->whereIn('employee_id', array_column($grants, 'employeeId'))
                ->whereIn('reference_id', array_column($grants, 'referenceId'))
                ->get(['employee_id', 'reference_id']);

        $existingGrantKeys = [];

        foreach ($existingEntries as $entry) {
            $existingGrantKeys[$entry->employee_id.':'.$entry->reference_id] = true;
        }

        $eligibleEmployeeCount = 0;
        $totalEntitlementDays = 0.0;

        foreach ($grants as $grant) {
            $grantKey = $grant['employeeId'].':'.$grant['referenceId'];

            if (isset($existingGrantKeys[$grantKey])) {
                continue;
            }

            $eligibleEmployeeCount++;
            $totalEntitlementDays += $grant['entitlementDays'];
        }

        return new AnnualEntitlementPreviewData(
            available: true,
            eligibleEmployeeCount: $eligibleEmployeeCount,
            totalEntitlementDays: $totalEntitlementDays,
        );
    }
}
