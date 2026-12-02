<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Carbon\CarbonImmutable;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Approval\ResolveApprovalContext;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\DTOs\ApproveLeaveRequestData;
use Modules\Leave\DTOs\AuthorizedDocumentData;
use Modules\Leave\DTOs\CancelLeaveRequestData;
use Modules\Leave\DTOs\LeaveDecisionEligibilityData;
use Modules\Leave\DTOs\LeaveQuotaSummaryData;
use Modules\Leave\DTOs\LeaveRequestCounts;
use Modules\Leave\DTOs\LeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestDecisionData;
use Modules\Leave\DTOs\LeaveRequestPreviewData;
use Modules\Leave\DTOs\RejectLeaveRequestData;
use Modules\Leave\DTOs\SubmitLeaveRequestData;
use Modules\Leave\Enums\QuotaPeriod;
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
        private readonly EmployeeContract $employees,
        private readonly LeaveTypeContract $leaveTypes,
        private readonly ResolveApprovalContext $resolveContext,
        private readonly LeaveRequestPolicy $policy,
    ) {}

    public function submit(SubmitLeaveRequestData $data): LeaveRequestData
    {
        return $this->submitLeaveRequest->handle($data);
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

    public function hasOverlap(int $employeeId, CarbonImmutable $startDate, CarbonImmutable $endDate): bool
    {
        return $this->requests->hasOverlap($employeeId, $startDate, $endDate);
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
    public function pendingDirectReports(int $actorUserId, UserRole $actorRole): array
    {
        $actor = $this->employees->findByUserId($actorUserId);

        if ($actor === null || ! $actor->isActive) {
            return [];
        }

        $models = $this->requests->submittedRequestsForApprover($actor->id);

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
}
