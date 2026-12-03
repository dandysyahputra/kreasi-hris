<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Modules\Leave\DTOs\AnnualEntitlementRunData;

final class RunAnnualEntitlements
{
    public function __construct(
        private readonly FindAnnualEntitlementCandidates $candidates,
        private readonly GrantAnnualEntitlement $grant,
    ) {}

    public function handle(CarbonImmutable $asOfDate, ?int $actorUserId = null): AnnualEntitlementRunData
    {
        $candidateData = $this->candidates->handle($asOfDate);

        if ($candidateData === null) {
            return new AnnualEntitlementRunData(
                available: false,
                grantedEmployeeCount: 0,
                totalGrantedDays: 0.0,
                message: 'Jenis cuti tahunan yang memotong saldo belum dikonfigurasi.',
            );
        }

        $grantedEmployeeCount = 0;
        $totalGrantedDays = 0.0;

        foreach ($candidateData['grants'] as $candidate) {
            $entry = $this->grant->handle(
                employeeId: $candidate['employeeId'],
                joinDate: $candidate['joinDate'],
                leaveType: $candidateData['leaveType'],
                asOfDate: $asOfDate,
                actorUserId: $actorUserId,
            );

            if ($entry === null) {
                continue;
            }

            $grantedEmployeeCount++;
            $totalGrantedDays += (float) $entry->getAttribute('amount_days');
        }

        return new AnnualEntitlementRunData(
            available: true,
            grantedEmployeeCount: $grantedEmployeeCount,
            totalGrantedDays: $totalGrantedDays,
        );
    }
}
