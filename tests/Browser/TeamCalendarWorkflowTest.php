<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Modules\Employee\Models\Employee;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;

it('shows only a manager direct reports in the team calendar', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 10:00:00', (string) config('app.display_timezone')));

    $managerUser = User::factory()->create([
        'email' => 'browser.manager@example.test',
        'password' => 'password',
    ]);
    $manager = Employee::factory()->for($managerUser)->create(['is_active' => true]);
    $directReportUser = User::factory()->create(['name' => 'Karyawan Tim']);
    $directReport = Employee::factory()->for($directReportUser)->create([
        'is_active' => true,
        'approver_id' => $manager->id,
    ]);
    $outsideTeamUser = User::factory()->create(['name' => 'Karyawan Luar Tim']);
    $outsideTeam = Employee::factory()->for($outsideTeamUser)->create(['is_active' => true]);
    $leaveType = LeaveType::factory()->create(['name' => 'Izin Keperluan Keluarga']);

    LeaveRequest::factory()->create([
        'employee_id' => $directReport->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-11',
        'status' => RequestStatus::Approved,
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $outsideTeam->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-11',
        'status' => RequestStatus::Approved,
    ]);

    $page = visit('/login');

    $page->fill('#email', 'browser.manager@example.test')
        ->fill('#password', 'password')
        ->click('Masuk')
        ->assertUrlIs('/beranda')
        ->navigate('/kalender-cuti')
        ->fill('input[type="month"]', '2026-12')
        ->assertSee('Kalender Cuti Tim')
        ->assertSee('Karyawan Tim')
        ->assertSee('Izin Keperluan Keluarga')
        ->assertDontSee('Karyawan Luar Tim');
});
