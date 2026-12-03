<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Filament\Resources\LeaveTypes\Pages\CreateLeaveType;
use App\Filament\Resources\LeaveTypes\Pages\EditLeaveType;
use App\Filament\Resources\LeaveTypes\Pages\ListLeaveTypes;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Leave\Enums\AttachmentRequirement;
use Modules\Leave\Enums\DayCountMode;
use Modules\Leave\Enums\LeaveUnit;
use Modules\Leave\Enums\QuotaPeriod;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class LeaveTypeResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_leave_types(): void
    {
        $admin = User::factory()->admin()->create();
        $leaveType = LeaveType::factory()->create(['name' => 'Cuti Khusus']);

        $this->actingAs($admin);

        Livewire::test(ListLeaveTypes::class)
            ->assertCanSeeTableRecords([$leaveType]);
    }

    public function test_employee_cannot_access_leave_type_resource(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get('/admin/leave-types')->assertForbidden();
    }

    public function test_admin_cannot_create_or_update_leave_type(): void
    {
        $admin = User::factory()->admin()->create();
        $leaveType = LeaveType::factory()->create();

        $this->actingAs($admin);

        $this->get('/admin/leave-types/create')->assertForbidden();
        $this->get('/admin/leave-types/'.$leaveType->getRouteKey().'/edit')->assertForbidden();
    }

    public function test_super_admin_can_create_leave_type(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        Livewire::test(CreateLeaveType::class)
            ->fillForm([
                'code' => 'SPECIAL_LEAVE',
                'name' => 'Cuti Khusus',
                'unit' => LeaveUnit::Day->value,
                'day_count_mode' => DayCountMode::WorkingDay->value,
                'attachment_requirement' => AttachmentRequirement::Optional->value,
                'min_notice_days' => 2,
                'quota_limit' => 5,
                'quota_period' => QuotaPeriod::Year->value,
                'deducts_balance' => false,
                'allows_backdating' => false,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('leave_types', [
            'code' => 'SPECIAL_LEAVE',
            'name' => 'Cuti Khusus',
            'unit' => LeaveUnit::Day->value,
            'deducts_balance' => false,
            'is_active' => true,
        ]);
    }

    public function test_super_admin_can_update_leave_type(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $leaveType = LeaveType::factory()->create(['is_active' => true, 'name' => 'Lama']);

        $this->actingAs($superAdmin);

        $unit = $leaveType->getAttribute('unit');
        $dayCountMode = $leaveType->getAttribute('day_count_mode');
        $attachment = $leaveType->getAttribute('attachment_requirement');
        $quotaPeriod = $leaveType->getAttribute('quota_period');

        Livewire::test(EditLeaveType::class, ['record' => $leaveType->getRouteKey()])
            ->fillForm([
                'code' => (string) $leaveType->getAttribute('code'),
                'name' => 'Baru',
                'unit' => $unit instanceof LeaveUnit ? $unit->value : (string) $unit,
                'day_count_mode' => $dayCountMode instanceof DayCountMode ? $dayCountMode->value : (string) $dayCountMode,
                'attachment_requirement' => $attachment instanceof AttachmentRequirement ? $attachment->value : (string) $attachment,
                'min_notice_days' => (int) $leaveType->getAttribute('min_notice_days'),
                'quota_limit' => $leaveType->getAttribute('quota_limit'),
                'quota_period' => $quotaPeriod instanceof QuotaPeriod ? $quotaPeriod->value : null,
                'deducts_balance' => (bool) $leaveType->getAttribute('deducts_balance'),
                'allows_backdating' => (bool) $leaveType->getAttribute('allows_backdating'),
                'is_active' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('leave_types', [
            'id' => $leaveType->id,
            'name' => 'Baru',
            'is_active' => false,
        ]);
    }

    public function test_super_admin_can_configure_policy_fields(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin);

        Livewire::test(CreateLeaveType::class)
            ->fillForm([
                'code' => 'LATE_POLICY',
                'name' => 'Izin Datang Terlambat',
                'unit' => LeaveUnit::Occurrence->value,
                'day_count_mode' => DayCountMode::CalendarDay->value,
                'attachment_requirement' => AttachmentRequirement::None->value,
                'min_notice_days' => 0,
                'min_tenure_months' => 3,
                'quota_limit' => 3,
                'quota_period' => QuotaPeriod::Month->value,
                'deducts_balance' => false,
                'requires_arrival_time' => true,
                'latest_arrival_time' => '12:00',
                'requires_backup' => true,
                'allows_backdating' => false,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $leaveType = LeaveType::query()->where('code', 'LATE_POLICY')->firstOrFail();

        $this->assertSame(3, (int) $leaveType->getAttribute('min_tenure_months'));
        $this->assertTrue((bool) $leaveType->getAttribute('requires_arrival_time'));
        $this->assertTrue((bool) $leaveType->getAttribute('requires_backup'));
        $this->assertSame('12:00', substr((string) $leaveType->getAttribute('latest_arrival_time'), 0, 5));
    }

    public function test_leave_type_code_must_be_unique(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        LeaveType::factory()->create(['code' => 'DUPLICATE']);

        $this->actingAs($superAdmin);

        Livewire::test(CreateLeaveType::class)
            ->fillForm([
                'code' => 'DUPLICATE',
                'name' => 'Duplikat',
                'unit' => LeaveUnit::Day->value,
                'day_count_mode' => DayCountMode::WorkingDay->value,
                'attachment_requirement' => AttachmentRequirement::None->value,
                'min_notice_days' => 0,
                'quota_limit' => null,
                'quota_period' => null,
                'deducts_balance' => false,
                'allows_backdating' => false,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['code']);
    }

    public function test_quota_limit_requires_a_quota_period(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $this->actingAs($superAdmin);

        Livewire::test(CreateLeaveType::class)
            ->fillForm([
                'code' => 'QUOTA_WITHOUT_PERIOD',
                'name' => 'Kuota Tanpa Periode',
                'unit' => LeaveUnit::Day->value,
                'day_count_mode' => DayCountMode::WorkingDay->value,
                'attachment_requirement' => AttachmentRequirement::None->value,
                'min_notice_days' => 0,
                'quota_limit' => 5,
                'quota_period' => null,
                'deducts_balance' => false,
                'allows_backdating' => false,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['quota_period']);

        $this->assertDatabaseMissing('leave_types', ['code' => 'QUOTA_WITHOUT_PERIOD']);
    }

    public function test_quota_period_requires_a_quota_limit(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $this->actingAs($superAdmin);

        Livewire::test(CreateLeaveType::class)
            ->fillForm([
                'code' => 'PERIOD_WITHOUT_QUOTA',
                'name' => 'Periode Tanpa Kuota',
                'unit' => LeaveUnit::Day->value,
                'day_count_mode' => DayCountMode::WorkingDay->value,
                'attachment_requirement' => AttachmentRequirement::None->value,
                'min_notice_days' => 0,
                'quota_limit' => null,
                'quota_period' => QuotaPeriod::Month->value,
                'deducts_balance' => false,
                'allows_backdating' => false,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['quota_limit']);

        $this->assertDatabaseMissing('leave_types', ['code' => 'PERIOD_WITHOUT_QUOTA']);
    }

    public function test_required_arrival_time_must_be_set(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $this->actingAs($superAdmin);

        Livewire::test(CreateLeaveType::class)
            ->fillForm([
                'code' => 'MISSING_LATEST_ARRIVAL',
                'name' => 'Jam Tiba Wajib',
                'unit' => LeaveUnit::Occurrence->value,
                'day_count_mode' => DayCountMode::CalendarDay->value,
                'attachment_requirement' => AttachmentRequirement::None->value,
                'min_notice_days' => 0,
                'requires_arrival_time' => true,
                'latest_arrival_time' => null,
                'deducts_balance' => false,
                'allows_backdating' => false,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['latest_arrival_time']);

        $this->assertDatabaseMissing('leave_types', ['code' => 'MISSING_LATEST_ARRIVAL']);
    }

    public function test_latest_arrival_time_cannot_be_after_noon(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $this->actingAs($superAdmin);

        Livewire::test(CreateLeaveType::class)
            ->fillForm([
                'code' => 'AFTER_NOON_ARRIVAL',
                'name' => 'Jam Tiba Lewat Siang',
                'unit' => LeaveUnit::Occurrence->value,
                'day_count_mode' => DayCountMode::CalendarDay->value,
                'attachment_requirement' => AttachmentRequirement::None->value,
                'min_notice_days' => 0,
                'requires_arrival_time' => true,
                'latest_arrival_time' => '12:01',
                'deducts_balance' => false,
                'allows_backdating' => false,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['latest_arrival_time']);

        $this->assertDatabaseMissing('leave_types', ['code' => 'AFTER_NOON_ARRIVAL']);
    }
}
