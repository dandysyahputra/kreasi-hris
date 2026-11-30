<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Filament\Pages\CorrectLeaveBalance;
use App\Filament\Resources\LeaveBalanceEntries\LeaveBalanceEntryResource;
use App\Filament\Resources\LeaveBalanceEntries\Pages\ListLeaveBalanceEntries;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Actions\PostLeaveBalanceCorrection;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveType;
use RuntimeException;
use Tests\TestCase;

class ManualBalanceCorrectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_correct_balance_through_filament_page(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $employee = Employee::factory()->create();
        $leaveType = LeaveType::factory()->annual()->create();

        $this->actingAs($superAdmin);

        Livewire::test(CorrectLeaveBalance::class)
            ->fillForm([
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'amount_days' => 2.5,
                'reason' => 'Koreksi saldo akhir tahun',
                'discussed_with' => 'HRD Kreasi',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $entry = LeaveBalanceEntry::query()->firstOrFail();

        $this->assertSame($employee->id, $entry->employee_id);
        $this->assertSame($leaveType->id, $entry->leave_type_id);
        $this->assertSame(LeaveBalanceEntryType::Adjustment, $entry->entry_type);
        $this->assertSame(2.5, (float) $entry->amount_days);
        $this->assertSame('Koreksi saldo akhir tahun', $entry->reason);
        $this->assertSame('HRD Kreasi', $entry->discussed_with);
        $this->assertSame($superAdmin->id, $entry->actor_user_id);
        $this->assertSame(
            CarbonImmutable::today(config('app.display_timezone'))->toDateString(),
            CarbonImmutable::parse((string) $entry->effective_date)->toDateString(),
        );
        $this->assertSame(2.5, app(LeaveBalanceContract::class)->balanceFor($employee->id, $leaveType->id));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave_balance_entry.adjustment',
            'auditable_type' => LeaveBalanceEntry::class,
            'auditable_id' => $entry->id,
            'actor_user_id' => $superAdmin->id,
            'reason' => 'Koreksi saldo akhir tahun',
        ]);
    }

    public function test_correction_accepts_signed_amount(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $employee = Employee::factory()->create();
        $leaveType = LeaveType::factory()->annual()->create();

        app(PostLeaveBalanceCorrection::class)->handle(
            employeeId: $employee->id,
            leaveTypeId: $leaveType->id,
            amountDays: -1.5,
            reason: 'Koreksi over-posting',
            discussedWith: 'Atasan langsung',
            actorUserId: $superAdmin->id,
            actorRole: UserRole::SuperAdmin,
        );

        $this->assertSame(-1.5, app(LeaveBalanceContract::class)->balanceFor($employee->id, $leaveType->id));
    }

    public function test_correction_requires_reason(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $employee = Employee::factory()->create();
        $leaveType = LeaveType::factory()->annual()->create();

        try {
            app(PostLeaveBalanceCorrection::class)->handle(
                employeeId: $employee->id,
                leaveTypeId: $leaveType->id,
                amountDays: 1.0,
                reason: '   ',
                discussedWith: 'HRD Kreasi',
                actorUserId: $superAdmin->id,
                actorRole: UserRole::SuperAdmin,
            );
            $this->fail('Expected correction to reject blank reason.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseCount('leave_balance_entries', 0);
        }
    }

    public function test_correction_requires_discussed_with(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $employee = Employee::factory()->create();
        $leaveType = LeaveType::factory()->annual()->create();

        try {
            app(PostLeaveBalanceCorrection::class)->handle(
                employeeId: $employee->id,
                leaveTypeId: $leaveType->id,
                amountDays: 1.0,
                reason: 'Koreksi saldo',
                discussedWith: '   ',
                actorUserId: $superAdmin->id,
                actorRole: UserRole::SuperAdmin,
            );
            $this->fail('Expected correction to reject blank discussed_with.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseCount('leave_balance_entries', 0);
        }
    }

    public function test_admin_cannot_post_correction(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = Employee::factory()->create();
        $leaveType = LeaveType::factory()->annual()->create();

        try {
            app(PostLeaveBalanceCorrection::class)->handle(
                employeeId: $employee->id,
                leaveTypeId: $leaveType->id,
                amountDays: 1.0,
                reason: 'Koreksi saldo',
                discussedWith: 'HRD Kreasi',
                actorUserId: $admin->id,
                actorRole: UserRole::Admin,
            );
            $this->fail('Expected correction to reject admin role.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('leave_balance_entries', 0);
        }
    }

    public function test_admin_cannot_access_correction_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $this->get('/admin/correct-leave-balance')->assertForbidden();
    }

    public function test_balance_history_is_read_only_and_filterable_by_employee(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();
        $leaveType = LeaveType::factory()->annual()->create();

        $entry = LeaveBalanceEntry::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'entry_type' => LeaveBalanceEntryType::Adjustment,
            'amount_days' => 2.0,
            'discussed_with' => 'HRD Kreasi',
        ]);
        $otherEntry = LeaveBalanceEntry::factory()->create([
            'employee_id' => $otherEmployee->id,
            'leave_type_id' => $leaveType->id,
            'entry_type' => LeaveBalanceEntryType::Adjustment,
            'amount_days' => 3.0,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListLeaveBalanceEntries::class)
            ->assertCanSeeTableRecords([$entry, $otherEntry])
            ->filterTable('employee_id', $employee->id)
            ->assertCanSeeTableRecords([$entry])
            ->assertCanNotSeeTableRecords([$otherEntry]);

        $this->assertFalse(LeaveBalanceEntryResource::canCreate());
        $this->assertFalse(LeaveBalanceEntryResource::canEdit($entry));
        $this->assertFalse(LeaveBalanceEntryResource::canDelete($entry));
    }
}
