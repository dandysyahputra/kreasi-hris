<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Filament\Resources\LeaveTypes\Pages\CreateLeaveType;
use App\Livewire\LeaveRequestForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Leave\Enums\AttachmentRequirement;
use Modules\Leave\Enums\DayCountMode;
use Modules\Leave\Enums\LeaveUnit;
use Modules\Leave\Enums\QuotaPeriod;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

final class ConfigurableLeaveTypeAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_r3_new_active_leave_type_configuration_appears_in_employee_request_form(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $employeeUser = User::factory()->create();
        Employee::factory()->create(['user_id' => $employeeUser->id, 'is_active' => true]);
        LeaveType::factory()->create(['name' => 'Cuti Nonaktif', 'is_active' => false]);

        $this->actingAs($superAdmin);

        Livewire::test(CreateLeaveType::class)
            ->fillForm([
                'code' => 'SPECIAL_LEAVE',
                'name' => 'Cuti Khusus Uji',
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

        $this->actingAs($employeeUser);

        Livewire::test(LeaveRequestForm::class)
            ->assertSee('Cuti Khusus Uji')
            ->assertDontSee('Cuti Nonaktif');
    }
}
