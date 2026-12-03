<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Livewire\LeaveRequestDetail;
use App\Livewire\MyLeaveRequests;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Document\Models\Document;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\ApproveLeaveRequestData;
use Modules\Leave\DTOs\RejectLeaveRequestData;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class PortalLeaveRequestsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2026-12-01 09:00:00');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_request_list_has_loading_and_empty_states(): void
    {
        [$user, $employee] = $this->makeEmployee();

        $this->actingAs($user);

        Livewire::test(MyLeaveRequests::class)
            ->assertSee('Belum ada pengajuan yang cocok')
            ->assertSee('Ubah filter atau buat pengajuan baru.')
            ->assertSee('Buat Pengajuan')
            ->assertSee('Memuat pengajuan…');
    }

    public function test_employee_sees_only_own_requests(): void
    {
        [$user, $employee] = $this->makeEmployee();
        [, $otherEmployee] = $this->makeEmployee();
        $type = LeaveType::factory()->create();

        $this->createRequest($employee, $type, [
            'reason' => 'Cuti Saya 1',
            'status' => RequestStatus::Submitted,
        ]);
        $this->createRequest($otherEmployee, $type, [
            'reason' => 'Cuti Orang Lain',
            'status' => RequestStatus::Submitted,
        ]);

        $this->actingAs($user);

        Livewire::test(MyLeaveRequests::class)
            ->assertSee('Cuti Saya 1')
            ->assertDontSee('Cuti Orang Lain');
    }

    public function test_employee_sees_latest_decision_actor_and_time_in_request_list(): void
    {
        [$user, $employee] = $this->makeEmployee();
        $superAdmin = User::factory()->superAdmin()->create(['name' => 'Rina Super Admin']);
        $type = LeaveType::factory()->create(['deducts_balance' => false]);
        $request = $this->createRequest($employee, $type, [
            'status' => RequestStatus::Submitted,
            'submitted_at' => '2026-11-30 09:00:00',
        ]);

        app(LeaveRequestContract::class)->approve(new ApproveLeaveRequestData(
            requestId: $request->id,
            actorUserId: $superAdmin->id,
            actorRole: UserRole::SuperAdmin,
            reason: 'Disetujui sesuai kebijakan.',
        ));

        $this->actingAs($user);

        Livewire::test(MyLeaveRequests::class)
            ->assertSee('Disetujui')
            ->assertSee('Rina Super Admin')
            ->assertSee('01 Dec 2026')
            ->assertSee('Disetujui sesuai kebijakan.');
    }

    public function test_unauthenticated_user_gets_403_or_redirect(): void
    {
        $this->get('/pengajuan/saya')->assertRedirect('/login');
    }

    public function test_employee_can_cancel_submitted_request(): void
    {
        [$user, $employee] = $this->makeEmployee();
        $type = LeaveType::factory()->create();

        $request = $this->createRequest($employee, $type, [
            'status' => RequestStatus::Submitted,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-11',
        ]);

        $this->actingAs($user);

        Livewire::test(MyLeaveRequests::class)
            ->call('cancel', $request->id)
            ->assertSee('berhasil dibatalkan');

        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_employee_can_filter_requests_by_status_and_year(): void
    {
        [$user, $employee] = $this->makeEmployee();
        $type = LeaveType::factory()->create();

        $this->createRequest($employee, $type, [
            'reason' => 'Disetujui 2025',
            'status' => RequestStatus::Approved,
            'submitted_at' => '2025-05-02 10:00:00',
            'start_date' => '2025-05-03',
            'end_date' => '2025-05-04',
        ]);
        $this->createRequest($employee, $type, [
            'reason' => 'Diajukan 2026',
            'status' => RequestStatus::Submitted,
            'submitted_at' => '2026-11-20 10:00:00',
            'start_date' => '2026-11-21',
            'end_date' => '2026-11-22',
        ]);

        $this->actingAs($user);

        Livewire::test(MyLeaveRequests::class)
            ->assertSee('Disetujui 2025')
            ->assertSee('Diajukan 2026')
            ->set('statusFilter', 'approved')
            ->assertSee('Disetujui 2025')
            ->assertDontSee('Diajukan 2026')
            ->set('statusFilter', '')
            ->set('yearFilter', '2026')
            ->assertSee('Diajukan 2026')
            ->assertDontSee('Disetujui 2025');
    }

    public function test_employee_can_search_by_request_id_or_leave_type_name(): void
    {
        [$user, $employee] = $this->makeEmployee();
        $annual = LeaveType::factory()->annual()->create(['name' => 'Cuti Tahunan Khusus']);
        $sick = LeaveType::factory()->create(['name' => 'Izin Sakit Khusus']);

        $annualRequest = $this->createRequest($employee, $annual, [
            'reason' => 'Rahasia tahunan',
            'status' => RequestStatus::Submitted,
        ]);
        $sickRequest = $this->createRequest($employee, $sick, [
            'reason' => 'Rahasia sakit',
            'status' => RequestStatus::Submitted,
        ]);

        $this->actingAs($user);

        Livewire::test(MyLeaveRequests::class)
            ->set('searchFilter', '#'.$annualRequest->id)
            ->assertSee(route('leave-requests.show', ['leaveRequest' => $annualRequest->id]), false)
            ->assertDontSee(route('leave-requests.show', ['leaveRequest' => $sickRequest->id]), false)
            ->assertDontSee('Rahasia tahunan')
            ->set('searchFilter', '')
            ->set('leaveTypeFilter', (string) $sick->id)
            ->assertSee(route('leave-requests.show', ['leaveRequest' => $sickRequest->id]), false)
            ->assertDontSee(route('leave-requests.show', ['leaveRequest' => $annualRequest->id]), false)
            ->assertDontSee('Rahasia sakit');
    }

    public function test_requests_are_paginated_ten_per_page(): void
    {
        [$user, $employee] = $this->makeEmployee();
        $type = LeaveType::factory()->create();

        $requests = [];

        foreach (range(1, 11) as $number) {
            $requests[$number] = $this->createRequest($employee, $type, [
                'reason' => 'Cuti '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'status' => RequestStatus::Submitted,
                'submitted_at' => '2026-11-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT).' 09:00:00',
            ]);
        }

        $this->actingAs($user);

        Livewire::test(MyLeaveRequests::class)
            ->assertSee(route('leave-requests.show', ['leaveRequest' => $requests[11]->id]), false)
            ->assertDontSee(route('leave-requests.show', ['leaveRequest' => $requests[1]->id]), false)
            ->call('gotoPage', 2)
            ->assertSee(route('leave-requests.show', ['leaveRequest' => $requests[1]->id]), false)
            ->assertDontSee(route('leave-requests.show', ['leaveRequest' => $requests[11]->id]), false);
    }

    public function test_detail_is_visible_to_owner_and_hidden_from_other_employee(): void
    {
        [$ownerUser, $owner] = $this->makeEmployee();
        [$otherUser] = $this->makeEmployee();
        $type = LeaveType::factory()->create();

        $request = $this->createRequest($owner, $type, [
            'reason' => 'Detail Rahasia Pemilik',
            'status' => RequestStatus::Approved,
        ]);

        $this->actingAs($ownerUser);

        Livewire::test(LeaveRequestDetail::class, ['leaveRequest' => (string) $request->id])
            ->assertSee('Detail Pengajuan')
            ->assertSee('Detail Rahasia Pemilik')
            ->assertSee('Super Admin');

        $this->actingAs($otherUser);

        Livewire::test(LeaveRequestDetail::class, ['leaveRequest' => (string) $request->id])
            ->assertSee('Pengajuan Tidak Ditemukan')
            ->assertDontSee('Detail Rahasia Pemilik');
    }

    public function test_assigned_approver_and_admin_can_view_detail(): void
    {
        [$approverUser, $approver] = $this->makeEmployee();
        [$ownerUser, $owner] = $this->makeEmployee([
            'approver_id' => $approver->id,
        ]);
        $type = LeaveType::factory()->create();

        $request = $this->createRequest($owner, $type, [
            'reason' => 'Menunggu Persetujuan Atasan',
            'status' => RequestStatus::Submitted,
        ]);

        $this->actingAs($approverUser);

        Livewire::test(LeaveRequestDetail::class, ['leaveRequest' => (string) $request->id])
            ->assertSee('Detail Pengajuan')
            ->assertSee('Menunggu Persetujuan Atasan')
            ->assertSee($approverUser->name);

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(LeaveRequestDetail::class, ['leaveRequest' => (string) $request->id])
            ->assertSee('Detail Pengajuan')
            ->assertSee('Menunggu Persetujuan Atasan');
    }

    public function test_attachment_download_is_private_and_authorized(): void
    {
        Storage::fake('private');

        [$ownerUser, $owner] = $this->makeEmployee();
        [$otherUser] = $this->makeEmployee();
        $type = LeaveType::factory()->create();

        $document = Document::create([
            'uploaded_by_user_id' => $ownerUser->id,
            'disk' => 'private',
            'path' => 'leave-attachments/surat.pdf',
            'original_name' => 'surat.pdf',
            'mime_type' => 'application/pdf',
            'size' => 128,
        ]);

        Storage::disk('private')->put($document->path, 'isi rahasia');

        $request = $this->createRequest($owner, $type, [
            'attachment_document_id' => $document->id,
            'status' => RequestStatus::Submitted,
        ]);

        $this->actingAs($ownerUser)
            ->get(route('documents.show', ['document' => $document->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($otherUser)
            ->get(route('documents.show', ['document' => $document->id]))
            ->assertForbidden();

        Storage::disk('private')->assertExists($document->path);
    }

    public function test_detail_cancel_requires_reason_and_records_history(): void
    {
        [$user, $employee] = $this->makeEmployee();
        $type = LeaveType::factory()->create();

        $request = $this->createRequest($employee, $type, [
            'reason' => 'Acara keluarga',
            'status' => RequestStatus::Submitted,
        ]);

        $this->actingAs($user);

        Livewire::test(LeaveRequestDetail::class, ['leaveRequest' => (string) $request->id])
            ->set('cancelReason', '')
            ->call('cancel')
            ->assertHasErrors('cancelReason')
            ->set('cancelReason', 'Tidak jadi cuti')
            ->call('cancel')
            ->assertHasNoErrors()
            ->assertSee('berhasil dibatalkan');

        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'status' => 'cancelled',
        ]);
        $this->assertDatabaseHas('leave_request_decisions', [
            'leave_request_id' => $request->id,
            'reason' => 'Tidak jadi cuti',
        ]);
    }

    public function test_detail_displays_proxy_reason_and_confirmation_note_separately(): void
    {
        [, $approver] = $this->makeEmployee();
        [$ownerUser, $owner] = $this->makeEmployee([
            'approver_id' => $approver->id,
        ]);
        $admin = User::factory()->admin()->create();
        $type = LeaveType::factory()->create(['deducts_balance' => false]);
        $request = $this->createRequest($owner, $type, [
            'status' => RequestStatus::Submitted,
        ]);

        app(LeaveRequestContract::class)->reject(new RejectLeaveRequestData(
            requestId: $request->id,
            actorUserId: $admin->id,
            actorRole: UserRole::Admin,
            reason: 'Dokumen pendukung belum lengkap.',
            confirmationNote: 'Atasan dikonfirmasi melalui telepon.',
        ));

        $this->actingAs($ownerUser);

        Livewire::test(LeaveRequestDetail::class, ['leaveRequest' => (string) $request->id])
            ->assertSee('Alasan')
            ->assertSee('Dokumen pendukung belum lengkap.')
            ->assertSee('Catatan Konfirmasi Atasan')
            ->assertSee('Atasan dikonfirmasi melalui telepon.');
    }

    public function test_approved_request_cannot_be_cancelled_from_detail(): void
    {
        [$user, $employee] = $this->makeEmployee();
        $type = LeaveType::factory()->create();

        $request = $this->createRequest($employee, $type, [
            'status' => RequestStatus::Approved,
        ]);

        $this->actingAs($user);

        Livewire::test(LeaveRequestDetail::class, ['leaveRequest' => (string) $request->id])
            ->assertSee('Detail Pengajuan')
            ->assertDontSee('Batalkan Pengajuan')
            ->call('cancel')
            ->assertSee('Pengajuan ini tidak dapat dibatalkan.');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: User, 1: Employee}
     */
    private function makeEmployee(array $overrides = []): array
    {
        $user = User::factory()->create();
        $employee = Employee::factory()->create(array_merge([
            'user_id' => $user->id,
            'is_active' => true,
        ], $overrides));

        return [$user, $employee];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createRequest(Employee $employee, LeaveType $type, array $overrides = []): LeaveRequest
    {
        return LeaveRequest::factory()->create(array_merge([
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'status' => RequestStatus::Submitted,
            'submitted_at' => CarbonImmutable::now(),
        ], $overrides));
    }
}
