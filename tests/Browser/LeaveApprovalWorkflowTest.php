<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Modules\Employee\Models\Employee;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;

it('lets an employee submit a request and see who approved it and when', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 10:00:00', (string) config('app.display_timezone')));

    $employeeUser = User::factory()->create([
        'name' => 'Rani Karyawan',
        'email' => 'browser.employee@example.test',
        'password' => 'password',
    ]);
    $approverUser = User::factory()->create([
        'name' => 'Budi Atasan',
        'email' => 'browser.approver@example.test',
        'password' => 'password',
    ]);

    $approver = Employee::factory()->for($approverUser)->create(['is_active' => true]);
    Employee::factory()->for($employeeUser)->create([
        'is_active' => true,
        'approver_id' => $approver->id,
    ]);
    $leaveType = LeaveType::factory()->create([
        'code' => 'BROWSER_FAMILY_LEAVE',
        'name' => 'Izin Keperluan Keluarga',
        'deducts_balance' => false,
    ]);

    $page = visit('/login');

    $page->fill('#email', 'browser.employee@example.test')
        ->fill('#password', 'password')
        ->click('Masuk')
        ->assertUrlIs('/beranda')
        ->navigate('/pengajuan/baru')
        ->select('#leaveTypeId', (string) $leaveType->id)
        ->fill('#startDate', '2026-12-10')
        ->fill('#endDate', '2026-12-11')
        ->fill('#reason', 'Keperluan keluarga penting.')
        ->click('Ajukan Pengajuan')
        ->assertSee('Diajukan');

    $request = LeaveRequest::query()->sole();

    $this->assertDatabaseHas('leave_requests', [
        'id' => $request->id,
        'employee_id' => $request->employee_id,
        'status' => 'submitted',
    ]);

    $page->navigate('/akun')
        ->click('Keluar')
        ->assertUrlIs('/login')
        ->fill('#email', 'browser.approver@example.test')
        ->fill('#password', 'password')
        ->click('Masuk')
        ->assertUrlIs('/beranda')
        ->navigate('/persetujuan')
        ->assertSee('Rani Karyawan')
        ->click('Setujui')
        ->assertSee('Catatan Persetujuan')
        ->click('Ya, Setujui')
        ->assertSee('Catatan persetujuan wajib diisi minimal 5 karakter.')
        ->fill('#reason', 'Disetujui sesuai kebijakan.')
        ->click('Ya, Setujui')
        ->assertSee('berhasil disetujui');

    $this->assertDatabaseHas('leave_requests', [
        'id' => $request->id,
        'status' => 'approved',
    ]);
    $this->assertDatabaseHas('leave_request_decisions', [
        'leave_request_id' => $request->id,
        'actor_user_id' => $approverUser->id,
        'decision' => 'approved',
        'reason' => 'Disetujui sesuai kebijakan.',
    ]);

    $page->navigate('/akun')
        ->click('Keluar')
        ->assertUrlIs('/login')
        ->fill('#email', 'browser.employee@example.test')
        ->fill('#password', 'password')
        ->click('Masuk')
        ->assertUrlIs('/beranda')
        ->navigate('/pengajuan/saya')
        ->assertSee('Disetujui')
        ->assertSee('Budi Atasan')
        ->assertSee('03 Dec 2026 10:00')
        ->assertSee('Catatan: Disetujui sesuai kebijakan.');

    $this->assertAuthenticatedAs($employeeUser);
});
