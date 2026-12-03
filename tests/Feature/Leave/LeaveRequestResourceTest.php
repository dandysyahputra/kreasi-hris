<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Filament\Resources\LeaveRequests\Pages\ListLeaveRequests;
use App\Filament\Resources\LeaveRequests\Pages\ViewLeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class LeaveRequestResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_leave_requests(): void
    {
        $admin = User::factory()->admin()->create();
        $requester = User::factory()->create(['name' => 'Dandy Syahputra']);
        $employee = Employee::factory()->create(['user_id' => $requester->id]);
        $leaveType = LeaveType::factory()->create(['name' => 'Cuti Tahunan']);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListLeaveRequests::class)
            ->assertCanSeeTableRecords([$request])
            ->assertSee('Dandy Syahputra')
            ->assertSee('Cuti Tahunan');
    }

    public function test_leave_request_detail_renders_attachment_and_decision_history_without_raw_html(): void
    {
        $admin = User::factory()->admin()->create();
        $requester = User::factory()->create(['name' => 'Dandy Syahputra']);
        $employee = Employee::factory()->create(['user_id' => $requester->id]);
        $leaveType = LeaveType::factory()->create(['name' => 'Cuti Tahunan']);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Approved,
        ]);

        $this->actingAs($admin);

        Livewire::test(ViewLeaveRequest::class, ['record' => $request->getRouteKey()])
            ->assertSee('Dandy Syahputra')
            ->assertSee('Cuti Tahunan')
            ->assertSee('Tidak ada lampiran')
            ->assertDontSee('<span class=', false)
            ->assertDontSee('<table class=', false);
    }

    public function test_employee_cannot_access_leave_request_resource(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get('/admin/leave-requests')->assertForbidden();
    }

    public function test_admin_can_open_approved_request_cancellation_from_detail(): void
    {
        $admin = User::factory()->admin()->create();
        $approver = Employee::factory()->create(['is_active' => true]);
        $requester = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $type = LeaveType::factory()->create(['deducts_balance' => false]);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $type->id,
            'status' => RequestStatus::Approved,
        ]);

        $this->actingAs($admin);

        Livewire::test(ViewLeaveRequest::class, ['record' => $request->getRouteKey()])
            ->assertActionExists('cancel')
            ->callAction('cancel', [], ['recordKey' => (string) $request->getKey()])
            ->assertHasActionErrors(['reason', 'confirmation_note']);
    }

    public function test_super_admin_must_submit_a_valid_note_to_approve_a_fallback_request(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $requester = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => null,
        ]);
        $leaveType = LeaveType::factory()->create(['deducts_balance' => false]);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted,
        ]);

        $this->actingAs($superAdmin);

        Livewire::test(ViewLeaveRequest::class, ['record' => $request->getRouteKey()])
            ->callAction('approve', [], ['recordKey' => (string) $request->getKey()])
            ->assertHasActionErrors(['reason']);

        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'status' => RequestStatus::Submitted->value,
        ]);

        Livewire::test(ViewLeaveRequest::class, ['record' => $request->getRouteKey()])
            ->callAction(
                'approve',
                ['reason' => 'Disetujui sesuai kebijakan.'],
                ['recordKey' => (string) $request->getKey()],
            )
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('leave_request_decisions', [
            'leave_request_id' => $request->id,
            'decision' => 'approved',
            'reason' => 'Disetujui sesuai kebijakan.',
            'actor_user_id' => $superAdmin->id,
        ]);
    }
}
