<?php

declare(strict_types=1);

namespace Modules\Leave\Approval;

use Modules\Employee\Contracts\EmployeeContract;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\DTOs\LeaveRequestData;
use UnexpectedValueException;

final class ResolveApprovalContext
{
    public function __construct(private readonly EmployeeContract $employees) {}

    public function handle(LeaveRequestData $request, int $actorUserId, UserRole $actorRole): ApprovalContext
    {
        $requester = $this->employees->findById($request->employeeId);

        if ($requester === null) {
            throw new UnexpectedValueException('Informasi pemohon tidak tersedia. Muat ulang halaman, lalu hubungi admin jika masalah berlanjut.');
        }

        $assignedApprover = null;

        if ($requester->approverId !== null && $requester->approverId !== $requester->id) {
            $approver = $this->employees->findById($requester->approverId);
            $assignedApprover = $approver?->isActive ? $approver : null;
        }

        return new ApprovalContext(
            request: $request,
            requester: $requester,
            actorEmployee: $this->employees->findByUserId($actorUserId),
            actorUserId: $actorUserId,
            actorRole: $actorRole,
            assignedApprover: $assignedApprover,
        );
    }
}
