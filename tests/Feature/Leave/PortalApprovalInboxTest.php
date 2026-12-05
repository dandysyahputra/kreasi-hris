<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Livewire\ApprovalInbox;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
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

    public function test_approval_modal_has_dialog_semantics_and_escape_close(): void
    {
        $managerUser = User::factory()->create();
        $manager = Employee::factory()->create([
            'user_id' => $managerUser->id,
            'is_active' => true,
        ]);
        $requester = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $manager->id,
        ]);
        $type = LeaveType::factory()->create();
        $request = LeaveRequest::factory()->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $type->id,
            'status' => RequestStatus::Submitted,
        ]);

        Livewire::actingAs($managerUser)
            ->test(ApprovalInbox::class)
            ->call('openAction', $request->id, 'approve')
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('@keydown.escape.window', false);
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

    public function test_admin_proxy_approval_requires_and_records_confirmation_note(): void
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
            'status' => RequestStatus::Submitted,
        ]);

        $this->actingAs($admin);

        $component = Livewire::test(ApprovalInbox::class)
            ->call('openAction', $request->id, 'approve')
            ->assertSee('Catatan Konfirmasi Atasan')
            ->assertSee('(wajib)')
            ->call('submitAction')
            ->assertSee('Catatan persetujuan wajib diisi minimal 5 karakter.')
            ->set('reason', 'Disetujui sesuai kebijakan.')
            ->call('submitAction')
            ->assertSee('Catatan konfirmasi atasan wajib diisi.');

        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'status' => 'submitted',
        ]);

        $component
            ->set('confirmationNote', 'Atasan dikonfirmasi melalui telepon.')
            ->call('submitAction')
            ->assertSee('berhasil disetujui');

        $this->assertDatabaseHas('leave_request_decisions', [
            'leave_request_id' => $request->id,
            'actor_role' => UserRole::Admin->value,
            'on_behalf_of_employee_id' => $approver->id,
            'reason' => 'Disetujui sesuai kebijakan.',
            'confirmation_note' => 'Atasan dikonfirmasi melalui telepon.',
        ]);
    }

    public function test_super_admin_must_enter_a_valid_approval_note_for_fallback_request(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $requester = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => null,
        ]);
        $type = LeaveType::factory()->create(['deducts_balance' => false]);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $type->id,
            'status' => RequestStatus::Submitted,
        ]);

        $this->actingAs($superAdmin);

        Livewire::test(ApprovalInbox::class)
            ->call('openAction', $request->id, 'approve')
            ->assertDontSee('Catatan Konfirmasi Atasan')
            ->assertSee('Catatan Persetujuan')
            ->call('submitAction')
            ->assertSee('Catatan persetujuan wajib diisi minimal 5 karakter.')
            ->set('reason', 'abcd')
            ->call('submitAction')
            ->assertSee('Catatan persetujuan wajib diisi minimal 5 karakter.')
            ->set('reason', 'Disetujui sesuai kebijakan.')
            ->call('submitAction')
            ->assertSee('berhasil disetujui');

        $this->assertDatabaseHas('leave_request_decisions', [
            'leave_request_id' => $request->id,
            'decision' => 'approved',
            'reason' => 'Disetujui sesuai kebijakan.',
            'confirmation_note' => null,
            'on_behalf_of_employee_id' => null,
        ]);
    }

    public function test_pending_backup_is_shown_with_warning_status_and_can_still_be_approved(): void
    {
        $approverUser = User::factory()->create();
        $approver = Employee::factory()->for($approverUser)->create(['is_active' => true]);
        $requester = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $backupUser = User::factory()->create(['name' => 'Dedi']);
        $backup = Employee::factory()->for($backupUser)->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $type = LeaveType::factory()->create(['requires_backup' => true]);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $type->id,
            'status' => RequestStatus::Submitted,
            'backup_employee_id' => $backup->id,
            'backup_status' => 'pending',
        ]);

        Livewire::actingAs($approverUser)
            ->test(ApprovalInbox::class)
            ->assertSee('Dedi')
            ->assertSee('Menunggu')
            ->call('openAction', $request->id, 'approve')
            ->assertSet('selectedRequestId', $request->id)
            ->assertSee('Konfirmasi Setujui');
    }

    public function test_pending_with_invalid_approver_is_listed_for_admin(): void
    {
        $withoutApprover = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => null,
        ]);
        $inactiveApprover = Employee::factory()->create(['is_active' => false]);
        $withInactiveApprover = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $inactiveApprover->id,
        ]);
        $type = LeaveType::factory()->create();

        $first = LeaveRequest::factory()->create([
            'employee_id' => $withoutApprover->id,
            'leave_type_id' => $type->id,
            'status' => RequestStatus::Submitted,
        ]);
        $second = LeaveRequest::factory()->create([
            'employee_id' => $withInactiveApprover->id,
            'leave_type_id' => $type->id,
            'status' => RequestStatus::Submitted,
        ]);

        $validApprover = Employee::factory()->create(['is_active' => true]);
        $validRequester = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $validApprover->id,
        ]);

        LeaveRequest::factory()->create([
            'employee_id' => $validRequester->id,
            'leave_type_id' => $type->id,
            'status' => RequestStatus::Approved,
        ]);

        $invalid = app(LeaveRequestContract::class)->pendingWithInvalidApprover();

        $this->assertCount(2, $invalid);
        $this->assertEqualsCanonicalizing([$first->id, $second->id], array_map(
            static fn ($request): int => $request->id,
            $invalid,
        ));
    }

    public function test_admin_can_reassign_pending_request_with_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $oldApprover = Employee::factory()->create(['is_active' => true]);
        $newApprover = Employee::factory()->create(['is_active' => true]);
        $requester = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $oldApprover->id,
        ]);
        $type = LeaveType::factory()->create(['deducts_balance' => false]);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $type->id,
            'status' => RequestStatus::Submitted,
        ]);

        $this->actingAs($admin);

        Livewire::test(ApprovalInbox::class)
            ->set('reassignApproverId', $newApprover->id)
            ->set('reassignReason', '')
            ->call('reassignApprover', $request->id)
            ->assertSee('Alasan penggantian atasan wajib diisi.');

        Livewire::test(ApprovalInbox::class)
            ->set('reassignApproverId', $newApprover->id)
            ->set('reassignReason', 'Atasan sebelumnya tidak tersedia.')
            ->call('reassignApprover', $request->id)
            ->assertSee('Atasan pengajuan berhasil diganti.');

        $this->assertDatabaseHas('employees', [
            'id' => $requester->id,
            'approver_id' => $newApprover->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave_request.reassign_approver',
            'actor_user_id' => $admin->id,
            'entity_id' => (string) $request->id,
        ]);
    }

    public function test_declined_backup_displays_domain_message_and_blocks_approval(): void
    {
        $approverUser = User::factory()->create();
        $approver = Employee::factory()->for($approverUser)->create(['is_active' => true]);
        $requester = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $backupUser = User::factory()->create(['name' => 'Dedi']);
        $backup = Employee::factory()->for($backupUser)->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $type = LeaveType::factory()->create(['requires_backup' => true]);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $type->id,
            'status' => RequestStatus::Submitted,
            'backup_employee_id' => $backup->id,
            'backup_status' => 'declined',
        ]);
        $message = 'Pengganti menolak. Minta pemohon memilih pengganti lain.';

        Livewire::actingAs($approverUser)
            ->test(ApprovalInbox::class)
            ->assertSee('Dedi')
            ->assertSee('Ditolak')
            ->assertSee($message)
            ->call('openAction', $request->id, 'approve')
            ->assertSet('selectedRequestId', null)
            ->assertSee($message);

        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'status' => 'submitted',
        ]);
        $this->assertDatabaseMissing('leave_request_decisions', [
            'leave_request_id' => $request->id,
            'decision' => 'approved',
        ]);
    }
}
