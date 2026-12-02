<?php

declare(strict_types=1);

namespace Modules\Employee\Actions;

use Carbon\CarbonInterface;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Employee\DTOs\EmployeeData;
use Modules\Employee\Models\Employee;

final class EmployeeRepository implements EmployeeContract
{
    public function findById(int $id): ?EmployeeData
    {
        return $this->findBy('id', $id);
    }

    public function findByUserId(int $userId): ?EmployeeData
    {
        return $this->findBy('user_id', $userId);
    }

    private function findBy(string $column, int $value): ?EmployeeData
    {
        $employee = Employee::query()
            ->with('user:id,name,email')
            ->where($column, $value)
            ->first();

        return $employee === null ? null : $this->toData($employee);
    }

    /**
     * @return list<EmployeeData>
     */
    public function activeEmployees(): array
    {
        return Employee::query()
            ->with('user:id,name,email')
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (Employee $employee): EmployeeData => $this->toData($employee))
            ->all();
    }

    public function hasDirectReports(int $employeeId): bool
    {
        return Employee::query()
            ->where('is_active', true)
            ->where('approver_id', $employeeId)
            ->exists();
    }

    private function toData(Employee $employee): EmployeeData
    {
        $user = $employee->user;
        $joinDate = $employee->getAttribute('join_date');

        return new EmployeeData(
            id: (int) $employee->getKey(),
            userId: (int) $employee->user_id,
            name: (string) ($user?->getAttribute('name') ?? ''),
            email: (string) ($user?->getAttribute('email') ?? ''),
            joinDate: $joinDate instanceof CarbonInterface ? $joinDate->toDateString() : (string) ($joinDate ?? ''),
            isActive: (bool) $employee->is_active,
            approverId: $employee->approver_id !== null ? (int) $employee->approver_id : null,
        );
    }
}
