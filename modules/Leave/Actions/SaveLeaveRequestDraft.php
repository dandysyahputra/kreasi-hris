<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\DTOs\SubmitLeaveRequestData;
use Modules\Leave\Enums\RequestStatus;

final class SaveLeaveRequestDraft
{
    public function __construct(
        private readonly LeaveRequestRepository $requests,
        private readonly EmployeeContract $employees,
    ) {}

    public function handle(SubmitLeaveRequestData $data, ?int $draftId = null): LeaveRequestData
    {
        $actor = $this->employees->findByUserId($data->actorUserId);

        if ($actor === null || ! $actor->isActive || $actor->id !== $data->employeeId) {
            throw new InvalidArgumentException('Pengajuan harus diajukan oleh pemilik profil karyawan yang aktif.');
        }

        if ($data->reason === '' || mb_strlen(trim($data->reason)) < 5) {
            throw new InvalidArgumentException('Alasan minimal 5 karakter.');
        }

        return DB::transaction(function () use ($data, $draftId): LeaveRequestData {
            if ($draftId !== null) {
                $draft = $this->requests->findOwnedDraftForUpdate($draftId, $data->employeeId);

                if ($draft === null) {
                    throw new InvalidArgumentException('Draft tidak ditemukan atau tidak dapat diubah.');
                }
            } else {
                $draft = $this->requests->create([
                    'employee_id' => $data->employeeId,
                    'leave_type_id' => $data->leaveTypeId,
                    'start_date' => $data->startDate->toDateString(),
                    'end_date' => $data->endDate->toDateString(),
                    'arrival_time' => $data->arrivalTime,
                    'reason' => trim($data->reason),
                    'attachment_document_id' => $data->attachmentDocumentId,
                    'days' => 0,
                    'status' => RequestStatus::Draft,
                    'submitted_at' => null,
                    'backup_employee_id' => $data->backupEmployeeId,
                    'backup_status' => null,
                    'backup_is_approver' => $data->backupIsApprover,
                    'handover_note' => $data->handoverNote,
                ]);
            }

            if ($draftId !== null) {
                $draft->fill([
                    'leave_type_id' => $data->leaveTypeId,
                    'start_date' => $data->startDate->toDateString(),
                    'end_date' => $data->endDate->toDateString(),
                    'arrival_time' => $data->arrivalTime,
                    'reason' => trim($data->reason),
                    'attachment_document_id' => $data->attachmentDocumentId,
                    'backup_employee_id' => $data->backupEmployeeId,
                    'backup_status' => null,
                    'backup_is_approver' => $data->backupIsApprover,
                    'handover_note' => $data->handoverNote,
                ]);
                $draft->save();
            }

            return $this->requests->toData($draft);
        });
    }
}
