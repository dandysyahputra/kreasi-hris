<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Employee\Models\Employee;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

final class MonthlyLeaveReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_monthly_leave_report_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $employeeUser = User::factory()->create(['name' => 'Budi Karyawan']);
        $employee = Employee::factory()->for($employeeUser)->create();
        $type = LeaveType::factory()->create(['name' => 'Cuti Tahunan']);

        LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-12-04',
            'end_date' => '2026-12-05',
            'days' => 2,
            'status' => RequestStatus::Approved,
            'reason' => 'Rahasia tidak boleh diekspor',
        ]);
        LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'start_date' => '2027-01-04',
            'end_date' => '2027-01-05',
            'days' => 2,
            'status' => RequestStatus::Approved,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('reports.monthly-leave', ['year' => 2026, 'month' => 12]))
            ->assertOk()
            ->assertHeader('content-disposition');

        $this->assertStringContainsString('Budi Karyawan', $response->streamedContent());
        $this->assertStringContainsString('Cuti Tahunan', $response->streamedContent());
        $this->assertStringNotContainsString('Rahasia tidak boleh diekspor', $response->streamedContent());
        $this->assertStringNotContainsString('2027-01-04', $response->streamedContent());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave_report.monthly_export',
            'actor_user_id' => $admin->id,
            'auditable_type' => 'leave_report',
        ]);
    }

    public function test_employee_cannot_download_monthly_leave_report(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)
            ->get(route('reports.monthly-leave', ['year' => 2026, 'month' => 12]))
            ->assertForbidden();
    }
}
