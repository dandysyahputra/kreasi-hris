<?php

declare(strict_types=1);

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\DTOs\LeaveQuotaSummaryData;

final class LeaveBalancePanel extends Component
{
    public ?int $employeeId = null;

    public string $employeeName = '';

    public function mount(EmployeeContract $employees): void
    {
        $userId = Auth::id();

        if ($userId === null) {
            return;
        }

        $employee = $employees->findByUserId((int) $userId);

        if ($employee !== null && $employee->isActive) {
            $this->employeeId = $employee->id;
            $this->employeeName = $employee->name;
        }
    }

    #[Computed]
    public function annualBalance(): float
    {
        if ($this->employeeId === null) {
            return 0.0;
        }

        return app(LeaveBalanceContract::class)->annualBalanceFor($this->employeeId);
    }

    #[Computed]
    public function lateArrivalQuota(): ?LeaveQuotaSummaryData
    {
        if ($this->employeeId === null) {
            return null;
        }

        $leaveType = app(LeaveTypeContract::class)->findByCode('LATE_ARRIVAL');

        if ($leaveType === null) {
            return null;
        }

        return app(LeaveRequestContract::class)->monthlyQuotaFor($this->employeeId, $leaveType->id);
    }

    public function render()
    {
        return view('livewire.leave-balance-panel');
    }
}
