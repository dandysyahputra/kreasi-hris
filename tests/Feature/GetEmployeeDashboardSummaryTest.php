<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\GetEmployeeDashboardSummary;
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

final class GetEmployeeDashboardSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2026-12-02 09:00:00');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_summary_uses_only_the_logged_in_employee_data(): void
    {
        $this->seed(LeaveTypeSeeder::class);

        $userA = User::factory()->create(['name' => 'Karyawan A']);
        $employeeA = Employee::factory()->create(['user_id' => $userA->id]);
        $userB = User::factory()->create(['name' => 'Karyawan B']);
        $employeeB = Employee::factory()->create(['user_id' => $userB->id]);

        $annualLeave = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();
        $lateArrival = LeaveType::query()->where('code', 'LATE_ARRIVAL')->firstOrFail();

        LeaveBalanceEntry::factory()->create([
            'employee_id' => $employeeA->id,
            'leave_type_id' => $annualLeave->id,
            'amount_days' => 12,
        ]);

        LeaveBalanceEntry::factory()->create([
            'employee_id' => $employeeB->id,
            'leave_type_id' => $annualLeave->id,
            'amount_days' => 20,
        ]);

        LeaveRequest::factory()->create([
            'employee_id' => $employeeA->id,
            'leave_type_id' => $annualLeave->id,
            'status' => RequestStatus::Approved->value,
            'submitted_at' => CarbonImmutable::parse('2026-11-01 09:00:00'),
        ]);

        LeaveRequest::factory()->create([
            'employee_id' => $employeeA->id,
            'leave_type_id' => $annualLeave->id,
            'status' => RequestStatus::Rejected->value,
            'submitted_at' => CarbonImmutable::parse('2026-11-02 09:00:00'),
        ]);

        $submittedIds = [];

        foreach (range(1, 6) as $day) {
            $submittedIds[] = LeaveRequest::factory()->create([
                'employee_id' => $employeeA->id,
                'leave_type_id' => $annualLeave->id,
                'status' => RequestStatus::Submitted->value,
                'submitted_at' => CarbonImmutable::parse('2026-11-0'.$day.' 10:00:00'),
            ])->id;
        }

        LeaveRequest::factory()->count(2)->create([
            'employee_id' => $employeeB->id,
            'leave_type_id' => $annualLeave->id,
            'status' => RequestStatus::Submitted->value,
            'submitted_at' => CarbonImmutable::parse('2026-11-30 10:00:00'),
        ]);

        $this->actingAs($userA);

        $summary = $this->app->make(GetEmployeeDashboardSummary::class)->handle();

        $this->assertSame($employeeA->id, $summary->employeeId);
        $this->assertSame('Karyawan A', $summary->employeeName);
        $this->assertSame(12.0, $summary->annualLeaveBalance);
        $this->assertNotNull($summary->lateArrivalQuota);
        $this->assertSame($lateArrival->id, $summary->lateArrivalQuota->leaveTypeId);
        $this->assertSame(3.0, $summary->lateArrivalQuota->quotaLimit);
        $this->assertSame(3.0, $summary->lateArrivalQuota->quotaRemaining);
        $this->assertSame(6, $summary->counts->submitted);
        $this->assertSame(1, $summary->counts->approved);
        $this->assertSame(1, $summary->counts->rejected);
        $this->assertSame(0, $summary->counts->cancelled);
        $this->assertCount(5, $summary->recentRequests);
        $this->assertSame(array_reverse(array_slice($submittedIds, 1)), array_map(
            static fn ($data): int => $data->id,
            $summary->recentRequests,
        ));

        foreach ($summary->recentRequests as $data) {
            $this->assertSame($employeeA->id, $data->employeeId);
        }
    }

    public function test_summary_returns_empty_state_when_user_has_no_employee_profile(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        $this->actingAs(User::factory()->create());

        $summary = $this->app->make(GetEmployeeDashboardSummary::class)->handle();

        $this->assertNull($summary->employeeId);
        $this->assertNull($summary->employeeName);
        $this->assertNull($summary->annualLeaveBalance);
        $this->assertNull($summary->lateArrivalQuota);
        $this->assertSame(0, $summary->counts->submitted);
        $this->assertSame(0, $summary->counts->approved);
        $this->assertSame(0, $summary->counts->rejected);
        $this->assertSame(0, $summary->counts->cancelled);
        $this->assertSame([], $summary->recentRequests);
        $this->assertSame([], $summary->pendingApprovals);
        $this->assertSame(0, $summary->pendingApprovalCount);
    }

    public function test_summary_includes_pending_approvals_for_direct_reports(): void
    {
        $this->seed(LeaveTypeSeeder::class);

        $approverUser = User::factory()->create(['role' => UserRole::Employee]);
        $approver = Employee::factory()->for($approverUser)->create();
        $requesterUser = User::factory()->create(['role' => UserRole::Employee]);
        $requester = Employee::factory()->for($requesterUser)->create([
            'approver_id' => $approver->id,
        ]);
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();

        LeaveRequest::factory()->count(2)->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted,
        ]);

        LeaveRequest::factory()->create([
            'employee_id' => Employee::factory()->create()->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted,
        ]);

        $this->actingAs($approverUser);

        $summary = $this->app->make(GetEmployeeDashboardSummary::class)->handle();

        $this->assertSame(2, $summary->pendingApprovalCount);
        $this->assertCount(2, $summary->pendingApprovals);

        foreach ($summary->pendingApprovals as $request) {
            $this->assertSame($requester->id, $request->employeeId);
        }
    }

    public function test_late_arrival_quota_is_hidden_when_leave_type_is_missing(): void
    {
        $user = User::factory()->create();
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $annualLeave = LeaveType::factory()->annual()->create();

        LeaveBalanceEntry::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $annualLeave->id,
            'amount_days' => 8,
        ]);

        $this->actingAs($user);

        $summary = $this->app->make(GetEmployeeDashboardSummary::class)->handle();

        $this->assertSame($employee->id, $summary->employeeId);
        $this->assertSame(8.0, $summary->annualLeaveBalance);
        $this->assertNull($summary->lateArrivalQuota);
        $this->assertSame([], $summary->recentRequests);
    }
}
