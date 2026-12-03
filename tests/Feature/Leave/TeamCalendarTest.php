<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Livewire\TeamCalendar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

final class TeamCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_approver_sees_only_direct_report_requests(): void
    {
        $approverUser = User::factory()->create();
        $approver = Employee::factory()->for($approverUser)->create(['is_active' => true]);
        $direct = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $outside = Employee::factory()->create(['is_active' => true]);
        $type = LeaveType::factory()->create(['name' => 'Cuti Uji']);

        LeaveRequest::factory()->create([
            'employee_id' => $direct->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-12-04',
            'end_date' => '2026-12-05',
            'status' => RequestStatus::Approved,
        ]);
        LeaveRequest::factory()->create([
            'employee_id' => $outside->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-12-04',
            'end_date' => '2026-12-05',
            'status' => RequestStatus::Approved,
            'reason' => 'Rahasia luar tim',
        ]);

        Livewire::actingAs($approverUser)
            ->test(TeamCalendar::class)
            ->set('month', '2026-12')
            ->assertSee($direct->user->name)
            ->assertSee('Cuti Uji')
            ->assertDontSee($outside->user->name)
            ->assertDontSee('Rahasia luar tim');
    }

    public function test_employee_without_direct_reports_sees_empty_calendar(): void
    {
        $user = User::factory()->create();
        Employee::factory()->for($user)->create(['is_active' => true]);

        Livewire::actingAs($user)
            ->test(TeamCalendar::class)
            ->set('month', '2026-12')
            ->assertSee('Tidak ada pengajuan tim');
    }
}
