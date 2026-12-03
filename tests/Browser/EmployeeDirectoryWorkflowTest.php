<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Employee\Models\Employee;

it('lets an administrator inspect employee status and direct approver in the directory', function (): void {
    $admin = User::factory()->admin()->create([
        'email' => 'browser.admin@example.test',
        'password' => 'password',
    ]);
    $approverUser = User::factory()->create(['name' => 'Atasan Langsung']);
    $approver = Employee::factory()->for($approverUser)->create(['is_active' => true]);
    $employeeUser = User::factory()->create(['name' => 'Karyawan Direktori']);
    Employee::factory()->for($employeeUser)->create([
        'is_active' => false,
        'approver_id' => $approver->id,
    ]);

    $page = visit('/login');

    $page->fill('#email', 'browser.admin@example.test')
        ->fill('#password', 'password')
        ->click('Masuk')
        ->assertUrlIs('/admin')
        ->navigate('/admin/employees')
        ->assertSee('Karyawan Direktori')
        ->assertSee('Atasan Langsung')
        ->assertSee('Tanggal Masuk')
        ->assertSee('Aktif');

    $this->assertAuthenticatedAs($admin);
});
