<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Livewire\MyLeaveRequests;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class PortalLeaveRequestsTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_sees_only_own_requests(): void
    {
        $user1 = User::factory()->create();
        $emp1 = Employee::factory()->create(['user_id' => $user1->id, 'is_active' => true]);

        $user2 = User::factory()->create();
        $emp2 = Employee::factory()->create(['user_id' => $user2->id, 'is_active' => true]);

        $type = LeaveType::factory()->create();

        $req1 = LeaveRequest::factory()->create([
            'employee_id' => $emp1->id,
            'leave_type_id' => $type->id,
            'reason' => 'Cuti Saya 1',
            'status' => RequestStatus::Submitted,
        ]);

        $req2 = LeaveRequest::factory()->create([
            'employee_id' => $emp2->id,
            'leave_type_id' => $type->id,
            'reason' => 'Cuti Orang Lain',
            'status' => RequestStatus::Submitted,
        ]);

        $this->actingAs($user1);

        Livewire::test(MyLeaveRequests::class)
            ->assertSee('Cuti Saya 1')
            ->assertDontSee('Cuti Orang Lain');
    }

    public function test_unauthenticated_user_gets_403_or_redirect(): void
    {
        $this->get('/pengajuan/saya')->assertRedirect('/login');
    }

    public function test_employee_can_cancel_submitted_request(): void
    {
        $user = User::factory()->create();
        $emp = Employee::factory()->create(['user_id' => $user->id, 'is_active' => true]);
        $type = LeaveType::factory()->create();

        $req = LeaveRequest::factory()->create([
            'employee_id' => $emp->id,
            'leave_type_id' => $type->id,
            'status' => RequestStatus::Submitted,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-11',
        ]);

        $this->actingAs($user);

        Livewire::test(MyLeaveRequests::class)
            ->call('cancel', $req->id)
            ->assertSee('berhasil dibatalkan');

        $this->assertDatabaseHas('leave_requests', [
            'id' => $req->id,
            'status' => 'cancelled',
        ]);
    }
}
