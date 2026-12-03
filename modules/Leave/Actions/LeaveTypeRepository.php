<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\DTOs\LeaveTypeData;
use Modules\Leave\Enums\AttachmentRequirement;
use Modules\Leave\Enums\DayCountMode;
use Modules\Leave\Enums\LeaveUnit;
use Modules\Leave\Enums\QuotaPeriod;
use Modules\Leave\Models\LeaveType;

final class LeaveTypeRepository implements LeaveTypeContract
{
    public function findByCode(string $code): ?LeaveTypeData
    {
        $leaveType = LeaveType::query()->where('code', $code)->first();

        if ($leaveType === null) {
            return null;
        }

        return $this->toData($leaveType);
    }

    public function findById(int $id): ?LeaveTypeData
    {
        $leaveType = LeaveType::query()->find($id);

        return $leaveType === null ? null : $this->toData($leaveType);
    }

    public function findActiveById(int $id): ?LeaveTypeData
    {
        $leaveType = LeaveType::query()->whereKey($id)->where('is_active', true)->first();

        return $leaveType === null ? null : $this->toData($leaveType);
    }

    /**
     * @return list<LeaveTypeData>
     */
    public function activeTypes(): array
    {
        return LeaveType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (LeaveType $leaveType): LeaveTypeData => $this->toData($leaveType))
            ->all();
    }

    private function toData(LeaveType $leaveType): LeaveTypeData
    {
        $unit = $leaveType->getAttribute('unit');
        $dayCountMode = $leaveType->getAttribute('day_count_mode');
        $attachment = $leaveType->getAttribute('attachment_requirement');
        $quotaPeriod = $leaveType->getAttribute('quota_period');

        return new LeaveTypeData(
            id: (int) $leaveType->getKey(),
            code: (string) $leaveType->getAttribute('code'),
            name: (string) $leaveType->getAttribute('name'),
            unit: $unit instanceof LeaveUnit ? $unit->value : (string) $unit,
            dayCountMode: $dayCountMode instanceof DayCountMode ? $dayCountMode->value : (string) $dayCountMode,
            deductsBalance: (bool) $leaveType->getAttribute('deducts_balance'),
            attachmentRequirement: $attachment instanceof AttachmentRequirement ? $attachment->value : (string) $attachment,
            minNoticeDays: (int) $leaveType->getAttribute('min_notice_days'),
            allowsBackdating: (bool) $leaveType->getAttribute('allows_backdating'),
            quotaLimit: $leaveType->getAttribute('quota_limit') !== null ? (int) $leaveType->getAttribute('quota_limit') : null,
            quotaPeriod: $quotaPeriod instanceof QuotaPeriod ? $quotaPeriod->value : ($quotaPeriod !== null ? (string) $quotaPeriod : null),
            isActive: (bool) $leaveType->getAttribute('is_active'),
            minTenureMonths: $leaveType->getAttribute('min_tenure_months') !== null ? (int) $leaveType->getAttribute('min_tenure_months') : null,
            requiresArrivalTime: (bool) $leaveType->getAttribute('requires_arrival_time'),
            latestArrivalTime: $leaveType->getAttribute('latest_arrival_time') !== null ? (string) $leaveType->getAttribute('latest_arrival_time') : null,
            requiresBackup: (bool) $leaveType->getAttribute('requires_backup'),
        );
    }
}
