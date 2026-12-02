<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Employee\Models\Employee;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

final class ScopedLeaveRequestSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_by_status_for_employee_excludes_other_employees_and_draft(): void
    {
        $leaveType = LeaveType::factory()->create();
        $employeeA = Employee::factory()->create();
        $employeeB = Employee::factory()->create();

        foreach ([
            RequestStatus::Submitted->value => 2,
            RequestStatus::Approved->value => 1,
            RequestStatus::Rejected->value => 1,
            RequestStatus::Cancelled->value => 1,
            RequestStatus::Draft->value => 1,
        ] as $status => $count) {
            LeaveRequest::factory()->count($count)->create([
                'employee_id' => $employeeA->id,
                'leave_type_id' => $leaveType->id,
                'status' => $status,
            ]);
        }

        LeaveRequest::factory()->count(3)->create([
            'employee_id' => $employeeB->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted->value,
        ]);

        LeaveRequest::factory()->count(2)->create([
            'employee_id' => $employeeB->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Approved->value,
        ]);

        $counts = $this->app->make(LeaveRequestContract::class)
            ->countsByStatusForEmployee($employeeA->id);

        $this->assertSame(2, $counts->submitted);
        $this->assertSame(1, $counts->approved);
        $this->assertSame(1, $counts->rejected);
        $this->assertSame(1, $counts->cancelled);
    }

    public function test_global_counts_still_include_every_employee(): void
    {
        $leaveType = LeaveType::factory()->create();
        $employeeA = Employee::factory()->create();
        $employeeB = Employee::factory()->create();

        LeaveRequest::factory()->count(2)->create([
            'employee_id' => $employeeA->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted->value,
        ]);

        LeaveRequest::factory()->count(3)->create([
            'employee_id' => $employeeB->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted->value,
        ]);

        LeaveRequest::factory()->create([
            'employee_id' => $employeeB->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Approved->value,
        ]);

        $counts = $this->app->make(LeaveRequestContract::class)->countsByStatus();

        $this->assertSame(5, $counts->submitted);
        $this->assertSame(1, $counts->approved);
    }

    public function test_recent_for_employee_returns_latest_five_owned_requests_with_type_names(): void
    {
        $leaveType = LeaveType::factory()->create(['name' => 'Cuti Tahunan']);
        $employeeA = Employee::factory()->create();
        $employeeB = Employee::factory()->create();

        $ownedIds = [];

        foreach (range(1, 7) as $day) {
            $ownedIds[] = LeaveRequest::factory()->create([
                'employee_id' => $employeeA->id,
                'leave_type_id' => $leaveType->id,
                'submitted_at' => CarbonImmutable::parse('2026-11-0'.$day.' 09:00:00'),
            ])->id;
        }

        LeaveRequest::factory()->create([
            'employee_id' => $employeeB->id,
            'leave_type_id' => $leaveType->id,
            'submitted_at' => CarbonImmutable::parse('2026-11-30 09:00:00'),
        ]);

        $recent = $this->app->make(LeaveRequestContract::class)
            ->recentForEmployee($employeeA->id);

        $this->assertCount(5, $recent);
        $this->assertSame(array_reverse(array_slice($ownedIds, 2)), array_map(
            static fn ($data): int => $data->id,
            $recent,
        ));

        foreach ($recent as $data) {
            $this->assertSame($employeeA->id, $data->employeeId);
            $this->assertSame('Cuti Tahunan', $data->leaveTypeName);
            $this->assertNull($data->employeeName);
        }
    }

    public function test_recent_for_employee_respects_custom_limit(): void
    {
        $leaveType = LeaveType::factory()->create();
        $employee = Employee::factory()->create();

        LeaveRequest::factory()->count(4)->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
        ]);

        $recent = $this->app->make(LeaveRequestContract::class)
            ->recentForEmployee($employee->id, 2);

        $this->assertCount(2, $recent);
    }

    public function test_recent_for_employee_query_count_does_not_grow_with_history(): void
    {
        $leaveType = LeaveType::factory()->create();
        $employee = Employee::factory()->create();
        $contract = $this->app->make(LeaveRequestContract::class);

        LeaveRequest::factory()->count(2)->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
        ]);

        $baseline = $this->countQueriesFor(fn () => $contract->recentForEmployee($employee->id));

        LeaveRequest::factory()->count(20)->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
        ]);

        $afterMoreHistory = $this->countQueriesFor(fn () => $contract->recentForEmployee($employee->id));

        $this->assertSame($baseline, $afterMoreHistory);
        $this->assertSame(2, $afterMoreHistory);
    }

    private function countQueriesFor(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $callback();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
