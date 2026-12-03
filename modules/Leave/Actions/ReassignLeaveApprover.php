<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\DTOs\ReassignLeaveApproverData;
use Modules\Leave\Enums\RequestStatus;

final class ReassignLeaveApprover
{
    public function __construct(
        private readonly LeaveRequestRepository $requests,
        private readonly EmployeeContract $employees,
        private readonly RecordAuditLog $auditLog,
    ) {}

    public function handle(ReassignLeaveApproverData $data): void
    {
        $reason = trim($data->reason);

        if ($reason === '') {
            throw new InvalidArgumentException('Alasan penugasan ulang wajib diisi.');
        }

        if (! $data->actorRole->isAdmin()) {
            throw new InvalidArgumentException('Anda tidak memiliki izin untuk mengganti approver.');
        }

        DB::transaction(function () use ($data, $reason): void {
            $request = $this->requests->findForUpdate($data->requestId);

            if ($request === null) {
                throw new InvalidArgumentException('Pengajuan tidak ditemukan.');
            }

            $status = $request->getAttribute('status');
            $status = $status instanceof RequestStatus ? $status : RequestStatus::tryFrom((string) $status);

            if ($status !== RequestStatus::Submitted) {
                throw new InvalidArgumentException('Approver hanya dapat diganti untuk pengajuan yang sedang diajukan.');
            }

            $employeeId = (int) $request->getAttribute('employee_id');
            $requester = $this->employees->findById($employeeId);
            $newApprover = $this->employees->findById($data->newApproverEmployeeId);

            if ($requester === null) {
                throw new InvalidArgumentException('Data pemohon tidak ditemukan.');
            }

            if ($newApprover === null || ! $newApprover->isActive) {
                throw new InvalidArgumentException('Approver baru harus karyawan aktif.');
            }

            if ($newApprover->id === $requester->id) {
                throw new InvalidArgumentException('Approver baru tidak boleh pemohon.');
            }

            if ($requester->approverId === $newApprover->id) {
                throw new InvalidArgumentException('Approver baru sama dengan penugasan lama.');
            }

            $before = [
                'approver_id' => $requester->approverId,
                'request_id' => $request->getKey(),
            ];

            $this->employees->reassignApprover($employeeId, $newApprover->id);

            $this->auditLog->handle(
                action: 'leave_request.reassign_approver',
                auditable: $request,
                before: $before,
                after: [
                    'approver_id' => $newApprover->id,
                    'request_id' => $request->getKey(),
                ],
                actorUserId: $data->actorUserId,
                reason: $reason,
            );
        });
    }
}
