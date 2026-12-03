<?php

declare(strict_types=1);

namespace Modules\Employee\Actions;

use Carbon\CarbonInterface;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Employee\DTOs\EmployeeData;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;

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

    public function roleForUser(int $userId): ?UserRole
    {
        $employee = Employee::query()
            ->with('user:id,role')
            ->where('user_id', $userId)
            ->first();

        $role = $employee?->user?->getAttribute('role');

        if ($role instanceof UserRole) {
            return $role;
        }

        return is_string($role) ? UserRole::tryFrom($role) : null;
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

    public function directReportsOf(int $employeeId): array
    {
        return Employee::query()
            ->with('user:id,name,email')
            ->where('is_active', true)
            ->where('approver_id', $employeeId)
            ->orderBy('id')
            ->get()
            ->map(fn (Employee $employee): EmployeeData => $this->toData($employee))
            ->all();
    }

    /** @return list<EmployeeData> */
    public function eligibleBackupsFor(int $employeeId): array
    {
        $employee = Employee::query()->with('user')->find($employeeId);
        if ($employee === null || $employee->approver_id === null) {
            return [];
        }

        $teamLeaderId = $employee->approver_id;
        $teamMembers = Employee::query()
            ->with('user:id,name,email')
            ->where('is_active', true)
            ->where('approver_id', $teamLeaderId)
            ->whereKeyNot($employeeId)
            ->get();

        return $teamMembers->map(fn (Employee $m): EmployeeData => $this->toData($m)
        )->all();
    }

    public function isEligibleBackup(int $requesterId, int $candidateId): bool
    {
        // Same team = same approver_id
        $candidate = Employee::query()->find($candidateId);
        if ($candidate === null || ! $candidate->is_active || $candidateId === $requesterId) {
            return false;
        }

        $requester = Employee::query()->find($requesterId);
        if ($requester === null) {
            return false;
        }

        return $candidate->approver_id === $requester->approver_id;
    }

    public function approverEmployeeOf(int $employeeId): ?EmployeeData
    {
        $employee = Employee::query()->with('user')->find($employeeId);
        if ($employee === null) {
            return null;
        }

        if ($employee->approver_id === null || $employee->approver_id === $employee->id) {
            return null;
        }

        return $this->toData($employee->approver);
    }

    public function reassignApprover(int $employeeId, int $newApproverEmployeeId): void
    {
        $employee = Employee::query()->findOrFail($employeeId);
        $employee->setAttribute('approver_id', $newApproverEmployeeId);
        $employee->save();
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
