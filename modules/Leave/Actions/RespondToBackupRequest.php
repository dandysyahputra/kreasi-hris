<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Leave\DTOs\RespondToBackupRequestData;
use Modules\Leave\Enums\BackupStatus;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Events\LeaveBackupResponded;
use Modules\Leave\Models\LeaveRequest;

final class RespondToBackupRequest
{
    public function __construct(
        private readonly LeaveRequestRepository $requests,
        private readonly EmployeeContract $employees,
        private readonly RecordAuditLog $auditLog,
    ) {}

    public function handle(RespondToBackupRequestData $data): void
    {
        $actorEmployee = $this->employees->findByUserId($data->actorUserId);

        if ($actorEmployee === null) {
            throw new InvalidArgumentException('Profil karyawan Anda tidak ditemukan. Hubungi admin.');
        }

        DB::transaction(function () use ($data, $actorEmployee): void {
            $request = LeaveRequest::query()->whereKey($data->requestId)->lockForUpdate()->first();

            if ($request === null) {
                throw new InvalidArgumentException('Pengajuan tidak ditemukan.');
            }

            if ((int) $request->getAttribute('backup_employee_id') !== $actorEmployee->id) {
                throw new InvalidArgumentException('Anda bukan pengganti yang ditetapkan.');
            }

            $currentStatus = $request->getAttribute('backup_status');

            if ($currentStatus !== BackupStatus::Pending->value) {
                throw new InvalidArgumentException('Pengganti telah merespons pengajuan ini.');
            }

            $requestStatus = $request->getAttribute('status');

            if (
                ! $requestStatus instanceof RequestStatus
                || ! in_array($requestStatus, [RequestStatus::Submitted, RequestStatus::Approved], true)
            ) {
                throw new InvalidArgumentException('Tidak dapat merespons pengajuan yang sudah ditentukan status akhirnya.');
            }

            $newStatus = $data->accept ? BackupStatus::Accepted->value : BackupStatus::Declined->value;

            $request->setAttribute('backup_status', $newStatus);
            $request->setAttribute('backup_responded_at', CarbonImmutable::now());
            $request->save();

            $this->auditLog->handle(
                action: 'leave_backup.'.($data->accept ? 'accepted' : 'declined'),
                auditable: $request,
                before: ['backup_status' => $currentStatus],
                after: ['backup_status' => $newStatus],
                actorUserId: $data->actorUserId,
            );

            event(new LeaveBackupResponded(
                data: new LeaveRequestEventData(
                    requestId: (int) $request->getKey(),
                    employeeId: (int) $request->getAttribute('employee_id'),
                    leaveTypeId: (int) $request->getAttribute('leave_type_id'),
                    status: $requestStatus,
                    decisionId: null,
                    actorUserId: $data->actorUserId,
                ),
                backupEmployeeId: $actorEmployee->id,
                accepted: $data->accept,
                note: $data->note,
            ));
        });
    }
}
