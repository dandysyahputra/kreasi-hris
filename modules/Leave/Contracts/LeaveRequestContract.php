<?php

declare(strict_types=1);

namespace Modules\Leave\Contracts;

use Carbon\CarbonImmutable;
use Modules\Identity\Enums\UserRole;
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
use Modules\Leave\DTOs\RejectLeaveRequestData;
use Modules\Leave\DTOs\RespondToBackupRequestData;
use Modules\Leave\DTOs\SubmitLeaveRequestData;

interface LeaveRequestContract
{
    public function submit(SubmitLeaveRequestData $data): LeaveRequestData;

    public function saveDraft(SubmitLeaveRequestData $data, ?int $draftId = null): LeaveRequestData;

    public function submitDraft(int $draftId, int $actorUserId): LeaveRequestData;

    public function deleteDraft(int $draftId, int $actorUserId): void;

    public function preview(SubmitLeaveRequestData $data): LeaveRequestPreviewData;

    public function find(int $id): ?LeaveRequestData;

    public function findForActor(int $id, int $actorUserId, UserRole $actorRole): ?LeaveRequestData;

    public function documentForActor(int $documentId, int $actorUserId, UserRole $actorRole): ?AuthorizedDocumentData;

    public function recordDocumentAccess(int $documentId, int $actorUserId, UserRole $actorRole): void;

    /**
     * @return list<LeaveRequestData>
     */
    public function pendingForApprover(int $actorUserId, UserRole $actorRole): array;

    /**
     * @return list<LeaveRequestData>
     */
    public function pendingWithInvalidApprover(): array;

    /**
     * @return list<LeaveRequestData>
     */
    public function teamCalendarBetween(
        int $actorUserId,
        UserRole $actorRole,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
    ): array;

    /**
     * @return list<LeaveRequestData>
     */
    public function monthlyReport(int $year, int $month): array;

    public function approve(ApproveLeaveRequestData $data): LeaveRequestDecisionData;

    public function reject(RejectLeaveRequestData $data): LeaveRequestDecisionData;

    public function cancel(CancelLeaveRequestData $data): LeaveRequestDecisionData;

    public function reassignApprover(
        int $requestId,
        int $newApproverEmployeeId,
        int $actorUserId,
        UserRole $actorRole,
        string $reason,
    ): void;

    public function changeBackup(ChangeBackupData $data): void;

    public function respondToBackup(RespondToBackupRequestData $data): void;

    public function hasOverlap(int $employeeId, CarbonImmutable $startDate, CarbonImmutable $endDate): bool;

    public function hasHistoryForEmployee(int $employeeId): bool;

    public function countsByStatus(): LeaveRequestCounts;

    public function countsByStatusForEmployee(int $employeeId): LeaveRequestCounts;

    /**
     * @return list<LeaveRequestData>
     */
    public function forEmployee(int $employeeId): array;

    public function pageForEmployee(
        int $employeeId,
        int $page,
        int $perPage,
        ?string $status = null,
        ?int $year = null,
        ?int $leaveTypeId = null,
        ?string $search = null,
    ): LeaveRequestPageData;

    /**
     * @return list<LeaveRequestData>
     */
    public function recentForEmployee(int $employeeId, int $limit = 5): array;

    /**
     * @return list<LeaveRequestData>
     */
    public function recentForCompany(int $limit = 5): array;

    /**
     * @return list<LeaveRequestData>
     */
    public function pendingDirectReports(int $actorUserId, UserRole $actorRole): array;

    /**
     * @return list<LeaveRequestDecisionData>
     */
    public function decisionsFor(int $requestId): array;

    /**
     * @param  list<int>  $requestIds
     * @return array<int, LeaveRequestDecisionData>
     */
    public function latestDecisionsFor(array $requestIds): array;

    public function decisionEligibility(int $requestId, int $actorUserId, UserRole $actorRole): LeaveDecisionEligibilityData;

    public function monthlyQuotaFor(int $employeeId, int $leaveTypeId, ?CarbonImmutable $asOfDate = null): ?LeaveQuotaSummaryData;

    /**
     * @return list<BackupAssignmentData>
     */
    public function backupAssignmentsFor(int $userId): array;
}
