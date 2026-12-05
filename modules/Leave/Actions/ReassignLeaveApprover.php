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
            throw new InvalidArgumentException('Alasan penggantian atasan wajib diisi.');
        }

        if (! $data->actorRole->isAdmin()) {
            throw new InvalidArgumentException('Anda tidak memiliki izin untuk mengganti atasan pengajuan.');
        }

        DB::transaction(function () use ($data, $reason): void {
            $request = $this->requests->findForUpdate($data->requestId);

            if ($request === null) {
                throw new InvalidArgumentException('Pengajuan tidak ditemukan.');
            }

            $status = $request->getAttribute('status');
            $status = $status instanceof RequestStatus ? $status : RequestStatus::tryFrom((string) $status);

            if ($status !== RequestStatus::Submitted) {
                throw new InvalidArgumentException('Atasan hanya dapat diganti sebelum keputusan diberikan.');
            }

            $employeeId = (int) $request->getAttribute('employee_id');
            $requester = $this->employees->findById($employeeId);
            $newApprover = $this->employees->findById($data->newApproverEmployeeId);

            if ($requester === null) {
                throw new InvalidArgumentException('Informasi pemohon tidak tersedia. Muat ulang halaman, lalu hubungi admin jika masalah berlanjut.');
            }

            if ($newApprover === null || ! $newApprover->isActive) {
                throw new InvalidArgumentException('Pilih atasan yang masih aktif.');
            }

            if ($newApprover->id === $requester->id) {
                throw new InvalidArgumentException('Pemohon tidak dapat menjadi atasannya sendiri.');
            }

            if ($requester->approverId === $newApprover->id) {
                throw new InvalidArgumentException('Karyawan tersebut sudah menjadi atasan pemohon.');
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
