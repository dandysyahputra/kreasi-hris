<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Leave\Approval\RequestStatusMachine;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Leave\DTOs\SubmitLeaveRequestData;
use Modules\Leave\Events\LeaveRequestSubmitted;

final class SubmitLeaveRequest
{
    public function __construct(
        private readonly ValidateLeaveRequest $validate,
        private readonly LeaveRequestRepository $requests,
        private readonly RequestStatusMachine $statusMachine,
        private readonly RecordAuditLog $auditLog,
    ) {}

    public function handle(SubmitLeaveRequestData $data): LeaveRequestData
    {
        $preview = $this->validate->handle($data);

        if (! $preview->valid) {
            $errors = $preview->errors;
            $message = reset($errors);

            throw new InvalidArgumentException($message === false ? 'Pengajuan tidak valid.' : $message);
        }

        $start = $data->startDate->startOfDay();
        $end = $data->endDate->startOfDay();

        return DB::transaction(function () use ($data, $start, $end, $preview): LeaveRequestData {
            if ($this->requests->hasOverlap($data->employeeId, $start, $end)) {
                throw new InvalidArgumentException('Pengajuan bertabrakan dengan pengajuan lain.');
            }

            $submittedAt = CarbonImmutable::now();
            $status = $this->statusMachine->initialStatus();

            $request = $this->requests->create([
                'employee_id' => $data->employeeId,
                'leave_type_id' => $data->leaveTypeId,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'arrival_time' => $data->arrivalTime,
                'reason' => $data->reason,
                'attachment_document_id' => $data->attachmentDocumentId,
                'days' => $preview->days,
                'status' => $status,
                'submitted_at' => $submittedAt,
            ]);

            $this->auditLog->handle(
                action: 'leave_request.submitted',
                auditable: $request,
                after: $request->toArray(),
                actorUserId: $data->actorUserId,
            );

            $requestData = $this->requests->toData($request);

            event(new LeaveRequestSubmitted(new LeaveRequestEventData(
                requestId: $requestData->id,
                employeeId: $requestData->employeeId,
                leaveTypeId: $requestData->leaveTypeId,
                status: $requestData->status,
                decisionId: null,
                actorUserId: $data->actorUserId,
            )));

            return $requestData;
        });
    }
}
