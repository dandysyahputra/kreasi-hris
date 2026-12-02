<?php

declare(strict_types=1);

namespace Modules\Employee\Contracts;

use Modules\Employee\DTOs\EmployeeData;

interface EmployeeContract
{
    public function findById(int $id): ?EmployeeData;

    public function findByUserId(int $userId): ?EmployeeData;

    /**
     * @return list<EmployeeData>
     */
    public function activeEmployees(): array;

    public function hasDirectReports(int $employeeId): bool;
}
