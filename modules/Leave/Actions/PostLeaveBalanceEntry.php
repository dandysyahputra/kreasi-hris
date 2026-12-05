<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Leave\DTOs\LeaveBalanceEntryData;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveBalanceEntry;

final class PostLeaveBalanceEntry
{
    public function __construct(private readonly RecordAuditLog $auditLog) {}

    public function handle(LeaveBalanceEntryData $data): ?LeaveBalanceEntry
    {
        if ($data->referenceType === '' || $data->referenceId === '') {
            throw new InvalidArgumentException('Pencatatan saldo belum dapat dilanjutkan. Hubungi admin.');
        }

        if ($data->entryType === LeaveBalanceEntryType::Adjustment && ($data->actorUserId === null || $data->reason === null || trim($data->reason) === '')) {
            throw new InvalidArgumentException('Petugas dan alasan koreksi wajib dicantumkan.');
        }

        return DB::transaction(function () use ($data): ?LeaveBalanceEntry {
            $existing = LeaveBalanceEntry::query()
                ->where('employee_id', $data->employeeId)
                ->where('leave_type_id', $data->leaveTypeId)
                ->where('entry_type', $data->entryType)
                ->where('reference_type', $data->referenceType)
                ->where('reference_id', $data->referenceId)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return null;
            }

            $entry = LeaveBalanceEntry::query()->create([
                'employee_id' => $data->employeeId,
                'leave_type_id' => $data->leaveTypeId,
                'entry_type' => $data->entryType,
                'amount_days' => $data->amountDays,
                'effective_date' => $data->effectiveDate->toDateString(),
                'reference_type' => $data->referenceType,
                'reference_id' => $data->referenceId,
                'reason' => $data->reason,
                'actor_user_id' => $data->actorUserId,
                'discussed_with' => $data->discussedWith,
            ]);

            $this->auditLog->handle(
                action: 'leave_balance_entry.'.$data->entryType->value,
                auditable: $entry,
                after: $entry->toArray(),
                actorUserId: $data->actorUserId,
                reason: $data->reason,
            );

            return $entry;
        });
    }
}
