<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\Models\LeaveType;

final class FindAnnualEntitlementCandidates
{
    public function __construct(
        private readonly EmployeeContract $employees,
        private readonly LeaveTypeContract $leaveTypes,
        private readonly ResolveAnnualEntitlementGrant $resolver,
    ) {}

    /**
     * @return array{
     *     leaveType: LeaveType,
     *     grants: list<array{
     *         employeeId: int,
     *         joinDate: CarbonImmutable,
     *         entitlementDays: float,
     *         referenceId: string
     *     }>
     * }|null
     */
    public function handle(CarbonImmutable $asOfDate): ?array
    {
        $leaveTypeData = $this->leaveTypes->findByCode('ANNUAL_LEAVE');

        if ($leaveTypeData === null || ! $leaveTypeData->deductsBalance) {
            return null;
        }

        $leaveType = LeaveType::query()->find($leaveTypeData->id);

        if ($leaveType === null) {
            return null;
        }

        $grants = [];

        foreach ($this->employees->activeEmployees() as $employee) {
            if ($employee->joinDate === '') {
                continue;
            }

            $joinDate = CarbonImmutable::parse($employee->joinDate);
            $grant = $this->resolver->handle($leaveType, $joinDate, $asOfDate);

            if ($grant === null) {
                continue;
            }

            $grants[] = [
                'employeeId' => $employee->id,
                'joinDate' => $joinDate,
                'entitlementDays' => $grant['entitlementDays'],
                'referenceId' => $grant['referenceId'],
            ];
        }

        return [
            'leaveType' => $leaveType,
            'grants' => $grants,
        ];
    }
}
