<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\DTOs\LeaveBalanceEntryData;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveBalanceEntry;

final class PostLeaveBalanceCorrection
{
    public function __construct(
        private readonly PostLeaveBalanceEntry $postEntry,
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

        $reason = trim($reason);
        $discussedWith = trim($discussedWith);

        if ($reason === '') {
            throw new \InvalidArgumentException('Alasan koreksi wajib diisi.');
        }

        if ($discussedWith === '') {
            throw new \InvalidArgumentException('Nama pihak yang didiskusikan (discussed_with) wajib diisi.');
        }

        $entry = $this->postEntry->handle(new LeaveBalanceEntryData(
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

        if ($entry === null) {
            throw new \RuntimeException('Koreksi saldo cuti gagal dicatat.');
        }

        return $entry;
    }
}
