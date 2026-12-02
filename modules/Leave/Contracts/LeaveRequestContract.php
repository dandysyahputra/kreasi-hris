<?php

declare(strict_types=1);

namespace Modules\Leave\Contracts;

use Carbon\CarbonImmutable;
use Modules\Identity\Enums\UserRole;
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

interface LeaveRequestContract
{
    public function submit(SubmitLeaveRequestData $data): LeaveRequestData;

    public function preview(SubmitLeaveRequestData $data): LeaveRequestPreviewData;

    public function find(int $id): ?LeaveRequestData;

    public function findForActor(int $id, int $actorUserId, UserRole $actorRole): ?LeaveRequestData;

    public function documentForActor(int $documentId, int $actorUserId, UserRole $actorRole): ?AuthorizedDocumentData;

    public function recordDocumentAccess(int $documentId, int $actorUserId, UserRole $actorRole): void;

    /**
     * @return list<LeaveRequestData>
     */
    public function pendingForApprover(int $actorUserId, UserRole $actorRole): array;

    public function approve(ApproveLeaveRequestData $data): LeaveRequestDecisionData;

    public function reject(RejectLeaveRequestData $data): LeaveRequestDecisionData;

    public function cancel(CancelLeaveRequestData $data): LeaveRequestDecisionData;

    public function hasOverlap(int $employeeId, CarbonImmutable $startDate, CarbonImmutable $endDate): bool;

    public function countsByStatus(): LeaveRequestCounts;

    public function countsByStatusForEmployee(int $employeeId): LeaveRequestCounts;

    /**
     * @return list<LeaveRequestData>
     */
    public function forEmployee(int $employeeId): array;

    /**
     * @return list<LeaveRequestData>
     */
    public function recentForEmployee(int $employeeId, int $limit = 5): array;

    /**
     * @return list<LeaveRequestData>
     */
    public function pendingDirectReports(int $actorUserId, UserRole $actorRole): array;

    /**
     * @return list<LeaveRequestDecisionData>
     */
    public function decisionsFor(int $requestId): array;

    public function decisionEligibility(int $requestId, int $actorUserId, UserRole $actorRole): LeaveDecisionEligibilityData;

    public function monthlyQuotaFor(int $employeeId, int $leaveTypeId, ?CarbonImmutable $asOfDate = null): ?LeaveQuotaSummaryData;
}
