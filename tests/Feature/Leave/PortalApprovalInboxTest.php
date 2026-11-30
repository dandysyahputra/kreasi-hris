<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Livewire\ApprovalInbox;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class PortalApprovalInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_approver_sees_only_direct_reports_pending_requests(): void
    {
        $managerUser = User::factory()->create();
        $managerEmp = Employee::factory()->create(['user_id' => $managerUser->id, 'is_active' => true]);

        $subUser = User::factory()->create();
        $subEmp = Employee::factory()->create([
            'user_id' => $subUser->id,
            'is_active' => true,
            'approver_id' => $managerEmp->id,
        ]);

        $otherEmp = Employee::factory()->create(['is_active' => true]);

        $type = LeaveType::factory()->create();

        $subReq = LeaveRequest::factory()->create([
            'employee_id' => $subEmp->id,
            'leave_type_id' => $type->id,
            'reason' => 'Pengajuan Bawahan',
            'status' => RequestStatus::Submitted,
        ]);

        $otherReq = LeaveRequest::factory()->create([
            'employee_id' => $otherEmp->id,
            'leave_type_id' => $type->id,
            'reason' => 'Pengajuan Orang Lain',
            'status' => RequestStatus::Submitted,
        ]);

        $this->actingAs($managerUser);

        Livewire::test(ApprovalInbox::class)
            ->assertSee('Pengajuan Bawahan')
            ->assertDontSee('Pengajuan Orang Lain');
    }

    public function test_reject_requires_reason(): void
    {
        $managerUser = User::factory()->create();
        $managerEmp = Employee::factory()->create(['user_id' => $managerUser->id, 'is_active' => true]);

        $subUser = User::factory()->create();
        $subEmp = Employee::factory()->create([
            'user_id' => $subUser->id,
            'is_active' => true,
            'approver_id' => $managerEmp->id,
        ]);

        $type = LeaveType::factory()->create();

        $subReq = LeaveRequest::factory()->create([
            'employee_id' => $subEmp->id,
            'leave_type_id' => $type->id,
            'status' => RequestStatus::Submitted,
        ]);

        $this->actingAs($managerUser);

        Livewire::test(ApprovalInbox::class)
            ->call('openAction', $subReq->id, 'reject')
            ->set('reason', '')
            ->call('submitAction')
            ->assertSee('Alasan penolakan wajib diisi.');
    }
}
