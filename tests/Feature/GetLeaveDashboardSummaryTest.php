<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\GetLeaveDashboardSummary;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Employee\Models\Employee;
use Modules\Leave\Database\Seeders\LeaveTypeSeeder;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

final class GetLeaveDashboardSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_counts_non_draft_requests_and_uses_logged_in_employee_annual_balance(): void
    {
        $this->seed(LeaveTypeSeeder::class);

        $user = User::factory()->create();
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();

        LeaveBalanceEntry::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'amount_days' => 12,
            'effective_date' => CarbonImmutable::parse('2026-11-01'),
        ]);

        foreach ([
            RequestStatus::Submitted->value => 4,
            RequestStatus::Approved->value => 2,
            RequestStatus::Rejected->value => 1,
            RequestStatus::Cancelled->value => 1,
        ] as $status => $count) {
            LeaveRequest::factory()->count($count)->create([
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'status' => $status,
            ]);
        }

        LeaveRequest::factory()->count(3)->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Draft->value,
        ]);

        $this->actingAs($user);

        $summary = $this->app->make(GetLeaveDashboardSummary::class)->handle();

        $this->assertSame(8, $summary->submittedTotal);
        $this->assertSame(4, $summary->waitingApproval);
        $this->assertSame(2, $summary->approved);
        $this->assertSame(1, $summary->rejected);
        $this->assertSame(12.0, $summary->annualLeaveBalance);
    }

    public function test_summary_returns_null_balance_when_logged_in_user_has_no_employee_profile(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        $this->actingAs(User::factory()->create());

        $summary = $this->app->make(GetLeaveDashboardSummary::class)->handle();

        $this->assertNull($summary->annualLeaveBalance);
    }
}
