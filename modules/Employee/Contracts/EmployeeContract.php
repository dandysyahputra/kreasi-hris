<?php

declare(strict_types=1);

namespace Modules\Employee\Contracts;

use Modules\Employee\DTOs\EmployeeData;
use Modules\Identity\Enums\UserRole;

interface EmployeeContract
{
    public function findById(int $id): ?EmployeeData;

    public function findByUserId(int $userId): ?EmployeeData;

    public function roleForUser(int $userId): ?UserRole;

    /**
     * @return list<EmployeeData>
     */
    public function activeEmployees(): array;

    public function hasDirectReports(int $employeeId): bool;

    /**
     * @return list<EmployeeData>
     */
    public function directReportsOf(int $employeeId): array;

    /**
     * @return list<EmployeeData>
     */
    public function eligibleBackupsFor(int $employeeId): array;

    public function isEligibleBackup(int $requesterId, int $candidateId): bool;

    public function approverEmployeeOf(int $employeeId): ?EmployeeData;

    public function reassignApprover(int $employeeId, int $newApproverEmployeeId): void;
}
