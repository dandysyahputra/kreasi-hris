<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Modules\Employee\Models\Employee;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;

it('lets an employee find a request by id and filter the history by status', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 10:00:00', (string) config('app.display_timezone')));

    $user = User::factory()->create([
        'email' => 'browser.history@example.test',
        'password' => 'password',
    ]);
    $employee = Employee::factory()->for($user)->create(['is_active' => true]);
    $leaveType = LeaveType::factory()->create(['name' => 'Izin Keperluan Keluarga']);
    $approved = LeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'status' => RequestStatus::Approved,
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-10',
    ]);
    $submitted = LeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'status' => RequestStatus::Submitted,
        'start_date' => '2026-12-11',
        'end_date' => '2026-12-11',
    ]);

    $page = visit('/login');

    $page->fill('#email', 'browser.history@example.test')
        ->fill('#password', 'password')
        ->click('Masuk')
        ->assertUrlIs('/beranda')
        ->navigate('/pengajuan/saya')
        ->fill('#searchFilter', '#'.$approved->id)
        ->assertPresent('a[href$="/pengajuan/'.$approved->id.'"]')
        ->assertNotPresent('a[href$="/pengajuan/'.$submitted->id.'"]')
        ->fill('#searchFilter', '')
        ->select('#statusFilter', RequestStatus::Approved->value)
        ->assertPresent('a[href$="/pengajuan/'.$approved->id.'"]')
        ->assertNotPresent('a[href$="/pengajuan/'.$submitted->id.'"]');
});

it('lets an employee navigate paginated request history', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 10:00:00', (string) config('app.display_timezone')));

    $user = User::factory()->create([
        'email' => 'browser.pagination@example.test',
        'password' => 'password',
    ]);
    $employee = Employee::factory()->for($user)->create(['is_active' => true]);
    $leaveType = LeaveType::factory()->create(['name' => 'Izin Keperluan Keluarga']);
    $requests = [];

    foreach (range(1, 11) as $number) {
        $requests[$number] = LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted,
            'submitted_at' => CarbonImmutable::parse('2026-11-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT).' 09:00:00'),
        ]);
    }

    $page = visit('/login');

    $page->fill('#email', 'browser.pagination@example.test')
        ->fill('#password', 'password')
        ->click('Masuk')
        ->assertUrlIs('/beranda')
        ->navigate('/pengajuan/saya')
        ->assertPresent('a[href$="/pengajuan/'.$requests[11]->id.'"]')
        ->assertNotPresent('a[href$="/pengajuan/'.$requests[1]->id.'"]')
        ->click('2')
        ->assertPresent('a[href$="/pengajuan/'.$requests[1]->id.'"]')
        ->assertNotPresent('a[href$="/pengajuan/'.$requests[11]->id.'"]');
});
