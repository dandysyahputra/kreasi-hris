<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Employee\Models\Employee;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;

it('lets the assigned backup accept a request from the employee portal', function (): void {
    $requesterUser = User::factory()->create(['name' => 'Rina Pemohon']);
    $backupUser = User::factory()->create([
        'name' => 'Dedi Pengganti',
        'email' => 'browser.backup@example.test',
        'password' => 'password',
    ]);

    $requester = Employee::factory()->for($requesterUser)->create(['is_active' => true]);
    $backup = Employee::factory()->for($backupUser)->create(['is_active' => true]);
    $leaveType = LeaveType::factory()->create([
        'name' => 'Cuti Dengan Pengganti',
        'requires_backup' => true,
    ]);
    $request = LeaveRequest::factory()->create([
        'employee_id' => $requester->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-11',
        'status' => 'submitted',
        'backup_employee_id' => $backup->id,
        'backup_status' => 'pending',
        'handover_note' => 'Tinjau pekerjaan yang masih berjalan.',
    ]);

    $page = visit('/login');

    $page->fill('#email', 'browser.backup@example.test')
        ->fill('#password', 'password')
        ->click('Masuk')
        ->assertUrlIs('/beranda')
        ->assertSee('Permintaan menjadi pengganti')
        ->assertSee('Rina Pemohon')
        ->assertSee('Tinjau pekerjaan yang masih berjalan.')
        ->click('Terima')
        ->assertSee('Terima permintaan pengganti?')
        ->click('Konfirmasi tanggapan')
        ->assertSee('Permintaan pengganti diterima.');

    $this->assertDatabaseHas('leave_requests', [
        'id' => $request->id,
        'backup_employee_id' => $backup->id,
        'backup_status' => 'accepted',
    ]);
    expect($request->fresh()->backup_responded_at)->not->toBeNull();
});
