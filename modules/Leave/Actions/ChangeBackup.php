<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\DTOs\ChangeBackupData;
use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Leave\Enums\BackupStatus;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Events\LeaveBackupChanged;
use Modules\Leave\Models\LeaveRequest;

final class ChangeBackup
{
    public function __construct(
        private readonly LeaveRequestRepository $requests,
        private readonly EmployeeContract $employees,
        private readonly RecordAuditLog $auditLog,
    ) {}

    public function handle(ChangeBackupData $data): void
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

            $requestStatus = $request->getAttribute('status');

            if ($requestStatus === RequestStatus::Rejected->value || $requestStatus === RequestStatus::Cancelled->value) {
                throw new InvalidArgumentException('Tidak dapat mengubah pengganti pada pengajuan yang sudah ditolak atau dibatalkan.');
            }

            $startDate = $request->getAttribute('start_date');
            $today = CarbonImmutable::today(config('app.display_timezone'));

            if ($requestStatus === RequestStatus::Approved->value && $startDate <= $today) {
                throw new InvalidArgumentException('Tidak dapat mengubah pengganti pada pengajuan yang sudah dimulai.');
            }

            $oldBackupEmployeeId = $request->getAttribute('backup_employee_id') !== null
                ? (int) $request->getAttribute('backup_employee_id')
                : null;

            $isOwner = $actorEmployee->id === (int) $request->getAttribute('employee_id');
            $actorRole = $isOwner ? UserRole::Employee : $this->resolveActorRole($data->actorUserId);

            if (! $isOwner && ! in_array($actorRole, [UserRole::Admin, UserRole::SuperAdmin], true)) {
                throw new InvalidArgumentException('Hanya pemohon, admin, atau super admin yang dapat mengubah pengganti.');
            }

            if (! $isOwner && $data->confirmationNote === null) {
                throw new InvalidArgumentException('Catatan konfirmasi wajib diisi untuk admin yang mengubah pengganti.');
            }

            if ($data->backupEmployeeId !== null && ! $data->backupIsApprover) {
                if (! $this->employees->isEligibleBackup((int) $request->getAttribute('employee_id'), $data->backupEmployeeId)) {
                    throw new InvalidArgumentException('Pilih karyawan lain yang layak sebagai pengganti.');
                }

                if ($this->requests->hasOverlap($data->backupEmployeeId, $request->getAttribute('start_date'), $request->getAttribute('end_date'))) {
                    throw new InvalidArgumentException('Pilihan pengganti tidak tersedia pada tanggal pengajuan.');
                }

                if ($this->requests->isBackupCommittedForOverlap($data->backupEmployeeId, $request->getAttribute('start_date'), $request->getAttribute('end_date'), (int) $request->getKey())) {
                    throw new InvalidArgumentException('Pilihan pengganti sudah ditugaskan untuk pengajuan lain.');
                }
            }

            $request->setAttribute('backup_employee_id', $data->backupEmployeeId);
            $request->setAttribute('backup_status', $data->backupEmployeeId !== null ? BackupStatus::Pending->value : null);
            $request->setAttribute('backup_responded_at', null);
            $request->setAttribute('backup_is_approver', $data->backupIsApprover);
            $request->setAttribute('handover_note', $data->handoverNote);
            $request->save();

            $this->auditLog->handle(
                action: 'leave_backup.changed',
                auditable: $request,
                before: ['backup_employee_id' => $oldBackupEmployeeId],
                after: ['backup_employee_id' => $data->backupEmployeeId, 'backup_status' => $request->getAttribute('backup_status')],
                actorUserId: $data->actorUserId,
            );

            event(new LeaveBackupChanged(
                data: new LeaveRequestEventData(
                    requestId: (int) $request->getKey(),
                    employeeId: (int) $request->getAttribute('employee_id'),
                    leaveTypeId: (int) $request->getAttribute('leave_type_id'),
                    status: $requestStatus instanceof RequestStatus ? $requestStatus : RequestStatus::from((string) $requestStatus),
                    decisionId: null,
                    actorUserId: $data->actorUserId,
                ),
                oldBackupEmployeeId: $oldBackupEmployeeId,
                newBackupEmployeeId: $data->backupEmployeeId,
                newBackupIsApprover: $data->backupIsApprover,
            ));
        });
    }

    private function resolveActorRole(int $userId): UserRole
    {
        return $this->employees->roleForUser($userId) ?? UserRole::Employee;
    }
}
