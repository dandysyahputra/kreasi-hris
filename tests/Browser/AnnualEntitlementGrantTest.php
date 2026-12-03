<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Modules\Employee\Models\Employee;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveEntitlementRule;
use Modules\Leave\Models\LeaveType;

it('lets a super admin preview and run annual grants idempotently', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00:00', (string) config('app.display_timezone')));

    $superAdmin = User::factory()->superAdmin()->create([
        'email' => 'browser.superadmin@example.test',
        'password' => 'password',
    ]);
    $leaveType = LeaveType::factory()->annual()->create();

    LeaveEntitlementRule::factory()->for($leaveType)->create([
        'min_tenure_months' => 3,
        'max_tenure_months' => 11,
        'entitlement_days' => 6,
        'is_active' => true,
    ]);

    $employee = Employee::factory()->create([
        'join_date' => '2026-09-01',
    ]);

    $page = visit('/login');

    $page->fill('#email', 'browser.superadmin@example.test')
        ->fill('#password', 'password')
        ->click('Masuk')
        ->assertUrlIs('/admin')
        ->navigate('/admin/leave-entitlement-rules')
        ->assertSee('Cuti Tahunan')
        ->click('Pratinjau Grant Tahunan')
        ->assertSee('1 karyawan akan menerima total hak cuti 6,00 hari.')
        ->click('Tutup')
        ->assertSee('Pratinjau grant selesai');

    $this->assertDatabaseCount('leave_balance_entries', 0);

    $page->click('Jalankan Grant Tahunan')
        ->assertSee('Jalankan grant hak cuti tahunan')
        ->click('Jalankan grant')
        ->assertSee('Proses grant selesai');

    $entry = LeaveBalanceEntry::query()->sole();

    expect($entry->entry_type)->toBe(LeaveBalanceEntryType::Accrual)
        ->and((float) $entry->amount_days)->toBe(6.0)
        ->and($entry->employee_id)->toBe($employee->id)
        ->and($entry->actor_user_id)->toBe($superAdmin->id);

    $page->click('Jalankan Grant Tahunan')
        ->click('Jalankan grant')
        ->assertSee('Tidak ada grant baru.');

    $this->assertDatabaseCount('leave_balance_entries', 1);
});
