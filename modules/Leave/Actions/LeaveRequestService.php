<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Approval\ResolveApprovalContext;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\DTOs\ApproveLeaveRequestData;
use Modules\Leave\DTOs\AuthorizedDocumentData;
use Modules\Leave\DTOs\BackupAssignmentData;
use Modules\Leave\DTOs\CancelLeaveRequestData;
use Modules\Leave\DTOs\ChangeBackupData;
use Modules\Leave\DTOs\LeaveDecisionEligibilityData;
use Modules\Leave\DTOs\LeaveQuotaSummaryData;
use Modules\Leave\DTOs\LeaveRequestCounts;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestDecisionData;
use Modules\Leave\DTOs\LeaveRequestPageData;
use Modules\Leave\DTOs\LeaveRequestPreviewData;
use Modules\Leave\DTOs\ReassignLeaveApproverData;
use Modules\Leave\DTOs\RejectLeaveRequestData;
use Modules\Leave\DTOs\RespondToBackupRequestData;
use Modules\Leave\DTOs\SubmitLeaveRequestData;
use Modules\Leave\Enums\BackupStatus;
use Modules\Leave\Enums\QuotaPeriod;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveRequestDecision;
use Modules\Leave\Policies\LeaveRequestPolicy;

final class LeaveRequestService implements LeaveRequestContract
{
    public function __construct(
        private readonly SubmitLeaveRequest $submitLeaveRequest,
        private readonly ValidateLeaveRequest $validateLeaveRequest,
        private readonly LeaveRequestRepository $requests,
        private readonly LeaveRequestDecisionRepository $decisions,
        private readonly FindLeaveRequestForActor $findForActor,
        private readonly AuthorizeDocumentAccess $authorizeDocument,
        private readonly RecordDocumentAccess $recordDocumentAccess,
        private readonly ListPendingLeaveRequests $listPending,
        private readonly ApproveLeaveRequest $approveLeaveRequest,
        private readonly RejectLeaveRequest $rejectLeaveRequest,
        private readonly CancelLeaveRequest $cancelLeaveRequest,
        private readonly ChangeBackup $changeBackup,
        private readonly RespondToBackupRequest $respondToBackup,
        private readonly EmployeeContract $employees,
        private readonly LeaveTypeContract $leaveTypes,
        private readonly ResolveApprovalContext $resolveContext,
        private readonly LeaveRequestPolicy $policy,
        private readonly SaveLeaveRequestDraft $saveDraft,
        private readonly SubmitLeaveRequestDraft $submitDraft,
        private readonly DeleteLeaveRequestDraft $deleteDraft,
        private readonly ReassignLeaveApprover $reassignApprover,
    ) {}

    public function submit(SubmitLeaveRequestData $data): LeaveRequestData
    {
        return $this->submitLeaveRequest->handle($data);
    }

    public function saveDraft(SubmitLeaveRequestData $data, ?int $draftId = null): LeaveRequestData
    {
        return $this->saveDraft->handle($data, $draftId);
    }

    public function submitDraft(int $draftId, int $actorUserId): LeaveRequestData
    {
        return $this->submitDraft->handle($draftId, $actorUserId);
    }

    public function deleteDraft(int $draftId, int $actorUserId): void
    {
        $this->deleteDraft->handle($draftId, $actorUserId);
    }

    public function preview(SubmitLeaveRequestData $data): LeaveRequestPreviewData
    {
        return $this->validateLeaveRequest->handle($data);
    }

    public function find(int $id): ?LeaveRequestData
    {
        $request = $this->requests->find($id);

        return $request === null ? null : $this->requests->toData($request);
    }

    public function findForActor(int $id, int $actorUserId, UserRole $actorRole): ?LeaveRequestData
    {
        return $this->findForActor->handle($id, $actorUserId, $actorRole);
    }

    public function documentForActor(int $documentId, int $actorUserId, UserRole $actorRole): ?AuthorizedDocumentData
    {
        return $this->authorizeDocument->handle($documentId, $actorUserId, $actorRole);
    }

    public function recordDocumentAccess(int $documentId, int $actorUserId, UserRole $actorRole): void
    {
        $this->recordDocumentAccess->handle($documentId, $actorUserId, $actorRole);
    }

    /**
     * @return list<LeaveRequestData>
     */
    public function pendingForApprover(int $actorUserId, UserRole $actorRole): array
    {
        return $this->listPending->handle($actorUserId, $actorRole);
    }

    /**
     * @return list<LeaveRequestData>
     */
    public function pendingWithInvalidApprover(): array
    {
        $invalid = [];

        foreach ($this->requests->submittedRequests() as $model) {
            $request = $this->requests->toData($model);
            $requester = $this->employees->findById($request->employeeId);

            if ($requester === null) {
                $invalid[] = $request;

                continue;
            }

            if ($requester->approverId === null || $requester->approverId === $requester->id) {
                $invalid[] = $request;

                continue;
            }

            $approver = $this->employees->findById($requester->approverId);

            if ($approver === null || ! $approver->isActive) {
                $invalid[] = $request;
            }
        }

        return $invalid;
    }

    /**
     * @return list<LeaveRequestData>
     */
    public function teamCalendarBetween(
        int $actorUserId,
        UserRole $actorRole,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
    ): array {
        $actor = $this->employees->findByUserId($actorUserId);

        if ($actor === null || ! $actor->isActive) {
            return [];
        }

        $employeeIds = [];

        if ($actorRole->isAdmin()) {
            $employeeIds = array_map(
                static fn ($employee): int => $employee->id,
                $this->employees->activeEmployees(),
            );
        } else {
            $employeeIds = array_map(
                static fn ($employee): int => $employee->id,
                $this->employees->directReportsOf($actor->id),
            );
        }

        $models = $this->requests->teamRequestsBetween($employeeIds, $startDate, $endDate);

        return array_map(
            fn (LeaveRequest $model): LeaveRequestData => $this->requests->toData($model),
            $models,
        );
    }

    /**
     * @return list<LeaveRequestData>
     */
    public function monthlyReport(int $year, int $month): array
    {
        $models = $this->requests->monthlyRequests($year, $month);

        return array_map(
            fn (LeaveRequest $model): LeaveRequestData => $this->requests->toData($model),
            $models,
        );
    }

    public function approve(ApproveLeaveRequestData $data): LeaveRequestDecisionData
    {
        return $this->approveLeaveRequest->handle($data);
    }

    public function reject(RejectLeaveRequestData $data): LeaveRequestDecisionData
    {
        return $this->rejectLeaveRequest->handle($data);
    }

    public function cancel(CancelLeaveRequestData $data): LeaveRequestDecisionData
    {
        return $this->cancelLeaveRequest->handle($data);
    }

    public function reassignApprover(
        int $requestId,
        int $newApproverEmployeeId,
        int $actorUserId,
        UserRole $actorRole,
        string $reason,
    ): void {
        $this->reassignApprover->handle(new ReassignLeaveApproverData(
            requestId: $requestId,
            newApproverEmployeeId: $newApproverEmployeeId,
            actorUserId: $actorUserId,
            actorRole: $actorRole,
            reason: $reason,
        ));
    }

    public function changeBackup(ChangeBackupData $data): void
    {
        $this->changeBackup->handle($data);
    }

    public function respondToBackup(RespondToBackupRequestData $data): void
    {
        $this->respondToBackup->handle($data);
    }

    public function hasOverlap(int $employeeId, CarbonImmutable $startDate, CarbonImmutable $endDate): bool
    {
        return $this->requests->hasOverlap($employeeId, $startDate, $endDate);
    }

    public function hasHistoryForEmployee(int $employeeId): bool
    {
        return $this->requests->hasHistoryForEmployee($employeeId);
    }

    public function countsByStatus(): LeaveRequestCounts
    {
        return $this->requests->countsByStatus();
    }

    public function countsByStatusForEmployee(int $employeeId): LeaveRequestCounts
    {
        return $this->requests->countsByStatusForEmployee($employeeId);
    }

    /**
     * @return list<LeaveRequestData>
     */
    public function forEmployee(int $employeeId): array
    {
        $models = $this->requests->requestsForEmployee($employeeId);

        return array_map(fn ($model) => $this->requests->toData($model), $models);
    }

    public function pageForEmployee(
        int $employeeId,
        int $page,
        int $perPage,
        ?string $status = null,
        ?int $year = null,
        ?int $leaveTypeId = null,
        ?string $search = null,
    ): LeaveRequestPageData {
        $paginator = $this->requests->paginateForEmployee(
            $employeeId,
            $page,
            $perPage,
            $status,
            $year,
            $leaveTypeId,
            $search,
        );

        $items = array_map(
            fn (LeaveRequest $model): LeaveRequestData => $this->requests->toData($model),
            $paginator->items(),
        );

        return new LeaveRequestPageData(
            items: $items,
            total: $paginator->total(),
            currentPage: $paginator->currentPage(),
            perPage: $paginator->perPage(),
            lastPage: max(1, $paginator->lastPage()),
        );
    }

    /**
     * @return list<LeaveRequestData>
     */
    public function recentForEmployee(int $employeeId, int $limit = 5): array
    {
        $models = $this->requests->recentRequestsForEmployee($employeeId, max(1, $limit));

        if ($models === []) {
            return [];
        }

        $leaveTypeNames = [];

        foreach ($this->leaveTypes->activeTypes() as $leaveType) {
            $leaveTypeNames[$leaveType->id] = $leaveType->name;
        }

        return array_map(
            fn ($model) => $this->requests->toDataWithoutEmployeeLookup($model, $leaveTypeNames),
            $models,
        );
    }

    /**
     * @return list<LeaveRequestData>
     */
    public function recentForCompany(int $limit = 5): array
    {
        $models = $this->requests->recentRequestsForCompany(max(1, $limit));

        return array_map(
            fn (LeaveRequest $model): LeaveRequestData => $this->requests->toData($model),
            $models,
        );
    }

    /**
     * @return list<LeaveRequestData>
     */
    public function pendingDirectReports(int $employeeId): array
    {
        $models = $this->requests->submittedRequestsForApprover($employeeId);

        return array_map(fn ($model) => $this->requests->toData($model), $models);
    }

    /**
     * @return list<LeaveRequestDecisionData>
     */
    public function decisionsFor(int $requestId): array
    {
        $models = LeaveRequestDecision::query()
            ->where('leave_request_id', $requestId)
            ->orderBy('created_at')
            ->get()
            ->all();

        return array_map(fn ($model) => $this->decisions->toData($model), $models);
    }

    /**
     * @param  list<int>  $requestIds
     * @return array<int, LeaveRequestDecisionData>
     */
    public function latestDecisionsFor(array $requestIds): array
    {
        return $this->decisions->latestForRequests($requestIds);
    }

    public function decisionEligibility(int $requestId, int $actorUserId, UserRole $actorRole): LeaveDecisionEligibilityData
    {
        $request = $this->requests->find($requestId);

        if ($request === null) {
            return new LeaveDecisionEligibilityData(
                canDecide: false,
                requiresOnBehalfNote: false,
                canCancel: false,
                isOwnRequest: false,
            );
        }

        $requestData = $this->requests->toData($request);
        $context = $this->resolveContext->handle($requestData, $actorUserId, $actorRole);
        $onBehalfOfEmployeeId = $context->onBehalfOfEmployeeId();

        return new LeaveDecisionEligibilityData(
            canDecide: $this->policy->decide($context),
            requiresOnBehalfNote: $onBehalfOfEmployeeId !== null,
            canCancel: $this->policy->cancel($context),
            isOwnRequest: $context->isRequester(),
        );
    }

    public function monthlyQuotaFor(int $employeeId, int $leaveTypeId, ?CarbonImmutable $asOfDate = null): ?LeaveQuotaSummaryData
    {
        $leaveType = $this->leaveTypes->findActiveById($leaveTypeId);

        if ($leaveType === null || $leaveType->quotaLimit === null || $leaveType->quotaLimit <= 0) {
            return null;
        }

        $period = QuotaPeriod::tryFrom((string) $leaveType->quotaPeriod);

        if ($period === null) {
            return null;
        }

        $start = $period === QuotaPeriod::Month
            ? ($asOfDate ?? CarbonImmutable::today(config('app.display_timezone')))->startOfMonth()
            : ($asOfDate ?? CarbonImmutable::today(config('app.display_timezone')))->startOfYear();
        $end = $period === QuotaPeriod::Month
            ? $start->endOfMonth()
            : $start->endOfYear();

        $used = $this->requests->usedDays($employeeId, $leaveTypeId, $start, $end);

        return new LeaveQuotaSummaryData(
            leaveTypeId: $leaveType->id,
            leaveTypeName: $leaveType->name,
            quotaLimit: (float) $leaveType->quotaLimit,
            quotaUsed: $used,
            quotaRemaining: max(0.0, (float) $leaveType->quotaLimit - $used),
            periodStart: $start,
            periodEnd: $end,
            unit: $leaveType->unit,
        );
    }

    /**
     * @return list<BackupAssignmentData>
     */
    public function backupAssignmentsFor(int $userId): array
    {
        $employee = $this->employees->findByUserId($userId);

        if ($employee === null) {
            return [];
        }

        $models = LeaveRequest::query()
            ->where('backup_employee_id', $employee->id)
            ->where('backup_status', BackupStatus::Pending->value)
            ->whereIn('status', [RequestStatus::Submitted->value, RequestStatus::Approved->value])
            ->orderByDesc('submitted_at')
            ->get()
            ->all();

        if ($models === []) {
            return [];
        }

        $leaveTypeIds = array_unique(array_map(
            fn ($model) => (int) $model->getAttribute('leave_type_id'),
            $models,
        ));

        $leaveTypeNames = [];
        foreach ($this->leaveTypes->activeTypes() as $leaveType) {
            $leaveTypeNames[$leaveType->id] = $leaveType->name;
        }

        $requesterIds = array_unique(array_map(
            fn ($model) => (int) $model->getAttribute('employee_id'),
            $models,
        ));

        $requesterNames = [];
        foreach ($requesterIds as $rid) {
            $requester = $this->employees->findById($rid);
            $requesterNames[$rid] = $requester !== null ? $requester->name : 'Karyawan #'.$rid;
        }

        return array_map(
            fn ($model): BackupAssignmentData => new BackupAssignmentData(
                requestId: (int) $model->getKey(),
                requesterName: $requesterNames[(int) $model->getAttribute('employee_id')] ?? '—',
                leaveTypeName: $leaveTypeNames[(int) $model->getAttribute('leave_type_id')] ?? '—',
                startDate: $model->getAttribute('start_date') instanceof CarbonInterface
                    ? CarbonImmutable::instance($model->getAttribute('start_date'))
                    : CarbonImmutable::parse((string) $model->getAttribute('start_date')),
                endDate: $model->getAttribute('end_date') instanceof CarbonInterface
                    ? CarbonImmutable::instance($model->getAttribute('end_date'))
                    : CarbonImmutable::parse((string) $model->getAttribute('end_date')),
                handoverNote: $model->getAttribute('handover_note') !== null
                    ? (string) $model->getAttribute('handover_note')
                    : null,
                backupStatus: (string) $model->getAttribute('backup_status'),
            ),
            $models,
        );
    }
}
