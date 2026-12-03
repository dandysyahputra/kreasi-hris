<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Livewire\Beranda;
use App\Livewire\LeaveRequestDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\ChangeBackupData;
use Modules\Leave\DTOs\RespondToBackupRequestData;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

final class PortalLeaveBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_change_backup_and_handover_note_when_request_is_submitted(): void
    {
        $user = User::factory()->create(['name' => 'Rina']);
        $approver = Employee::factory()->create(['is_active' => true]);
        $owner = Employee::factory()->for($user)->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $oldBackup = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $newBackup = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $leaveType = LeaveType::factory()->create(['requires_backup' => true]);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $owner->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-11',
            'status' => 'submitted',
            'backup_employee_id' => $oldBackup->id,
            'backup_status' => 'pending',
            'handover_note' => 'Catatan awal.',
        ]);

        Livewire::actingAs($user)
            ->test(LeaveRequestDetail::class, ['leaveRequest' => (string) $request->id])
            ->assertSee($oldBackup->user->name)
            ->assertSee('Menunggu')
            ->assertSee('Catatan awal.')
            ->assertSee('Ganti pengganti')
            ->call('openBackupModal')
            ->assertSee($newBackup->user->name)
            ->set('backupSelection', (string) $newBackup->id)
            ->set('handoverNote', 'Berikan pekerjaan aktif kepada Dedi.')
            ->call('saveBackup')
            ->assertHasNoErrors()
            ->assertSee('Pengganti berhasil diperbarui.')
            ->assertSee($newBackup->user->name);

        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'backup_employee_id' => $newBackup->id,
            'backup_status' => 'pending',
            'handover_note' => 'Berikan pekerjaan aktif kepada Dedi.',
        ]);
    }

    public function test_owner_cannot_change_backup_after_request_is_rejected(): void
    {
        $user = User::factory()->create();
        $owner = Employee::factory()->for($user)->create(['is_active' => true]);
        $leaveType = LeaveType::factory()->create(['requires_backup' => true]);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $owner->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-11',
            'status' => 'rejected',
        ]);

        Livewire::actingAs($user)
            ->test(LeaveRequestDetail::class, ['leaveRequest' => (string) $request->id])
            ->assertDontSee('Ganti pengganti')
            ->call('openBackupModal')
            ->assertSet('backupModalOpen', false)
            ->assertSee('Pengganti tidak dapat diubah pada pengajuan ini.');

        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'status' => 'rejected',
            'backup_employee_id' => null,
        ]);
    }

    public function test_another_employee_cannot_change_the_requesters_backup(): void
    {
        $ownerUser = User::factory()->create();
        $owner = Employee::factory()->for($ownerUser)->create(['is_active' => true]);
        $otherUser = User::factory()->create();
        Employee::factory()->for($otherUser)->create(['is_active' => true]);
        $leaveType = LeaveType::factory()->create(['requires_backup' => true]);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $owner->id,
            'leave_type_id' => $leaveType->id,
            'status' => 'submitted',
        ]);

        Livewire::actingAs($otherUser)
            ->test(LeaveRequestDetail::class, ['leaveRequest' => (string) $request->id])
            ->assertSee('Pengajuan tidak ditemukan')
            ->call('saveBackup')
            ->assertSet('backupModalOpen', false);

        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'backup_employee_id' => null,
            'backup_status' => null,
        ]);
    }

    public function test_only_the_assigned_backup_can_accept_or_decline(): void
    {
        $backupUser = User::factory()->create();
        $backup = Employee::factory()->for($backupUser)->create(['is_active' => true]);
        $otherUser = User::factory()->create();
        Employee::factory()->for($otherUser)->create(['is_active' => true]);
        $requester = Employee::factory()->create(['is_active' => true]);
        $leaveType = LeaveType::factory()->create(['requires_backup' => true]);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $leaveType->id,
            'status' => 'submitted',
            'backup_employee_id' => $backup->id,
            'backup_status' => 'pending',
        ]);

        try {
            app(LeaveRequestContract::class)->respondToBackup(new RespondToBackupRequestData(
                requestId: $request->id,
                actorUserId: $otherUser->id,
                accept: true,
                note: null,
            ));
            $this->fail('A user who is not assigned as backup must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Anda bukan pengganti yang ditetapkan.', $exception->getMessage());
        }

        app(LeaveRequestContract::class)->respondToBackup(new RespondToBackupRequestData(
            requestId: $request->id,
            actorUserId: $backupUser->id,
            accept: false,
            note: 'Tidak dapat mengambil alih pekerjaan.',
        ));

        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'backup_status' => 'declined',
        ]);
    }

    public function test_assigned_backup_can_accept_from_beranda(): void
    {
        $backupUser = User::factory()->create();
        $backup = Employee::factory()->for($backupUser)->create(['is_active' => true]);
        $requester = Employee::factory()->create(['is_active' => true]);
        $leaveType = LeaveType::factory()->create(['requires_backup' => true]);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-11',
            'status' => 'submitted',
            'backup_employee_id' => $backup->id,
            'backup_status' => 'pending',
        ]);

        Livewire::actingAs($backupUser)
            ->test(Beranda::class)
            ->call('openBackupResponseModal', $request->id, true)
            ->assertSet('backupResponseModalOpen', true)
            ->call('respondToBackup')
            ->assertSet('backupResponseModalOpen', false)
            ->assertSee('Permintaan pengganti diterima.');

        $this->assertSame('accepted', $request->fresh()->getAttribute('backup_status'));
        $this->assertNotNull($request->fresh()->getAttribute('backup_responded_at'));
    }

    public function test_assigned_backup_can_decline_from_beranda(): void
    {
        $backupUser = User::factory()->create();
        $backup = Employee::factory()->for($backupUser)->create(['is_active' => true]);
        $requester = Employee::factory()->create(['is_active' => true]);
        $leaveType = LeaveType::factory()->create(['requires_backup' => true]);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-11',
            'status' => 'submitted',
            'backup_employee_id' => $backup->id,
            'backup_status' => 'pending',
        ]);

        Livewire::actingAs($backupUser)
            ->test(Beranda::class)
            ->call('openBackupResponseModal', $request->id, false)
            ->assertSet('backupResponseModalOpen', true)
            ->call('respondToBackup')
            ->assertSet('backupResponseModalOpen', false)
            ->assertSee('Permintaan pengganti ditolak.');

        $this->assertSame('declined', $request->fresh()->getAttribute('backup_status'));
        $this->assertNotNull($request->fresh()->getAttribute('backup_responded_at'));
    }

    public function test_admin_can_change_backup_through_the_contract_with_a_confirmation_note(): void
    {
        $admin = User::factory()->admin()->create();
        Employee::factory()->for($admin)->create(['is_active' => true]);
        $approver = Employee::factory()->create(['is_active' => true]);
        $owner = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $newBackup = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $leaveType = LeaveType::factory()->create(['requires_backup' => true]);
        $request = LeaveRequest::factory()->create([
            'employee_id' => $owner->id,
            'leave_type_id' => $leaveType->id,
            'status' => 'submitted',
        ]);

        app(LeaveRequestContract::class)->changeBackup(new ChangeBackupData(
            requestId: $request->id,
            actorUserId: $admin->id,
            backupEmployeeId: $newBackup->id,
            backupIsApprover: false,
            handoverNote: 'Catatan untuk perubahan.',
            confirmationNote: 'Atasan dikonfirmasi melalui telepon.',
        ));

        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'backup_employee_id' => $newBackup->id,
            'backup_status' => 'pending',
        ]);
    }

    public function test_guest_is_redirected_from_request_detail(): void
    {
        $this->get('/pengajuan/1')->assertRedirect('/login');
    }
}
