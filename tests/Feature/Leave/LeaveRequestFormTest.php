<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Livewire\LeaveRequestForm;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery\MockInterface;
use Modules\Document\Models\Document;
use Modules\Employee\Models\Employee;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\DTOs\LeaveRequestPreviewData;
use Modules\Leave\Enums\AttachmentRequirement;
use Modules\Leave\Enums\DayCountMode;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Enums\LeaveUnit;
use Modules\Leave\Enums\QuotaPeriod;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;
use UnexpectedValueException;

class LeaveRequestFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2026-11-30 12:00:00');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_ai_prefill_only_updates_form_fields_without_creating_request(): void
    {
        $employee = $this->actingEmployee();
        $lateArrival = LeaveType::factory()->lateArrival()->create();

        session()->flash('ai_prefill', [
            'leaveTypeId' => $lateArrival->id,
            'startDate' => '2026-12-01',
            'endDate' => '2026-12-01',
            'arrivalTime' => '10:00',
        ]);

        Livewire::test(LeaveRequestForm::class)
            ->assertSet('leaveTypeId', $lateArrival->id)
            ->assertSet('startDate', '2026-12-01')
            ->assertSet('endDate', '2026-12-01')
            ->assertSet('arrivalTime', '10:00')
            ->assertSee('Saran dari teks telah diisi');

        $this->assertDatabaseCount('leave_requests', 0);
        $this->assertSame($employee->id, $employee->id);
    }

    public function test_ai_prefill_shows_the_leave_preview_without_submitting_the_request(): void
    {
        $employee = $this->actingEmployee(['join_date' => '2020-01-01']);
        $annualLeave = LeaveType::factory()->annual()->create();

        LeaveBalanceEntry::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $annualLeave->id,
            'amount_days' => 12,
            'effective_date' => '2026-11-30',
            'reference_type' => 'test',
            'reference_id' => 'ai-preview',
        ]);

        session()->flash('ai_prefill', [
            'leaveTypeId' => $annualLeave->id,
            'startDate' => '2026-12-15',
            'endDate' => '2026-12-17',
        ]);

        Livewire::test(LeaveRequestForm::class)
            ->assertSee('Cuti Tahunan')
            ->assertSee('Hari Kerja')
            ->assertSee('3 Hari')
            ->assertSee('Sisa Saldo Setelah Pengajuan')
            ->assertSee('9.00 hari');

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_authenticated_employee_can_open_the_form_page(): void
    {
        $user = User::factory()->create();
        Employee::factory()->create([
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/pengajuan')
            ->assertOk()
            ->assertSee('Pengajuan Cuti');
    }

    public function test_new_request_alias_route_is_available(): void
    {
        $user = User::factory()->create();
        Employee::factory()->create([
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/pengajuan/baru')
            ->assertOk()
            ->assertSee('Pengajuan Cuti');
    }

    public function test_backup_fields_are_only_shown_for_types_that_require_a_backup(): void
    {
        $this->actingEmployee();
        $regularType = $this->createLeaveType();
        $backupType = $this->createLeaveType(['requires_backup' => true]);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $regularType->id)
            ->assertDontSee('Pengganti selama cuti')
            ->assertDontSee('Catatan serah terima')
            ->set('leaveTypeId', $backupType->id)
            ->assertSee('Pengganti selama cuti')
            ->assertSee('Catatan serah terima');
    }

    public function test_backup_selection_is_required_when_the_selected_type_requires_one(): void
    {
        $this->actingEmployee();
        $leaveType = $this->createLeaveType(['requires_backup' => true]);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-07')
            ->set('reason', 'Keperluan keluarga')
            ->call('save')
            ->assertHasErrors('backupSelection')
            ->assertSee('Pilih rekan kerja sebagai pengganti atau pilih atasan langsung.');

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_backup_select_lists_eligible_teammates_but_not_the_requester(): void
    {
        $approver = Employee::factory()->create(['is_active' => true]);
        $requester = $this->actingEmployee(['approver_id' => $approver->id]);
        $backupUser = User::factory()->create(['name' => 'Dedi']);
        $backup = Employee::factory()->for($backupUser)->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $leaveType = $this->createLeaveType(['requires_backup' => true]);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->assertSee('value="'.$backup->id.'"', false)
            ->assertDontSee('value="'.$requester->id.'"', false);
    }

    public function test_empty_eligible_backup_list_offers_direct_approver_and_saves_it(): void
    {
        $employee = $this->actingEmployee();
        $leaveType = $this->createLeaveType(['requires_backup' => true]);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->assertSee('Tidak ada rekan kerja yang memenuhi syarat')
            ->assertSee('Atasan langsung akan menjadi pengganti Anda.')
            ->set('backupSelection', 'approver')
            ->set('handoverNote', 'Berikan pekerjaan aktif kepada atasan.')
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-07')
            ->set('reason', 'Keperluan keluarga')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('leave_requests', [
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'backup_employee_id' => null,
            'backup_is_approver' => true,
            'handover_note' => 'Berikan pekerjaan aktif kepada atasan.',
        ]);
    }

    public function test_preview_explains_backup_unavailability_and_two_way_conflict(): void
    {
        $approver = Employee::factory()->create(['is_active' => true]);
        $requester = $this->actingEmployee(['approver_id' => $approver->id]);
        $backup = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $otherEmployee = Employee::factory()->create(['is_active' => true]);
        $leaveType = $this->createLeaveType(['requires_backup' => true]);

        LeaveRequest::factory()->create([
            'employee_id' => $backup->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-04',
            'end_date' => '2026-12-04',
            'status' => 'submitted',
        ]);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('backupSelection', (string) $backup->id)
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-04')
            ->assertSee($backup->user->name.' sedang tidak tersedia pada tanggal tersebut.');

        LeaveRequest::query()->where('employee_id', $backup->id)->delete();
        LeaveRequest::factory()->create([
            'employee_id' => $otherEmployee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-04',
            'end_date' => '2026-12-04',
            'status' => 'submitted',
            'backup_employee_id' => $backup->id,
            'backup_status' => 'pending',
        ]);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('backupSelection', (string) $backup->id)
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-04')
            ->assertSee($backup->user->name.' sudah menjadi pengganti pada pengajuan lain di tanggal tersebut.');

        $this->assertSame($requester->approver_id, $backup->approver_id);
    }

    public function test_selected_backup_is_stored_with_the_handover_note(): void
    {
        $approver = Employee::factory()->create(['is_active' => true]);
        $requester = $this->actingEmployee(['approver_id' => $approver->id]);
        $backup = Employee::factory()->create([
            'is_active' => true,
            'approver_id' => $approver->id,
        ]);
        $leaveType = $this->createLeaveType(['requires_backup' => true]);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('backupSelection', (string) $backup->id)
            ->set('handoverNote', 'Serahkan jadwal cetak kepada rekan satu tim.')
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-07')
            ->set('reason', 'Keperluan keluarga')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('leave_requests', [
            'employee_id' => $requester->id,
            'leave_type_id' => $leaveType->id,
            'backup_employee_id' => $backup->id,
            'backup_status' => 'pending',
            'handover_note' => 'Serahkan jadwal cetak kepada rekan satu tim.',
        ]);
    }

    public function test_backup_handover_note_is_limited_to_500_characters(): void
    {
        $this->actingEmployee();
        $leaveType = $this->createLeaveType(['requires_backup' => true]);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('backupSelection', 'approver')
            ->set('handoverNote', str_repeat('a', 501))
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-04')
            ->set('reason', 'Keperluan keluarga')
            ->call('save')
            ->assertHasErrors('handoverNote');

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_form_submits_request_with_calculated_days(): void
    {
        $employee = $this->actingEmployee();
        $leaveType = $this->createLeaveType();

        $component = Livewire::test(LeaveRequestForm::class)
            ->assertSet('employeeId', $employee->id)
            ->set('leaveTypeId', $leaveType->id)
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-07')
            ->set('reason', 'Keperluan keluarga')
            ->call('save')
            ->assertHasNoErrors();

        $request = LeaveRequest::query()->firstOrFail();

        $component->assertRedirect(route('leave-requests.show', ['leaveRequest' => $request->id]));
        $this->assertSame('Pengajuan #'.$request->id.' berhasil dikirim.', session('leave_request_success'));

        $this->assertDatabaseHas('leave_requests', [
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'status' => 'submitted',
            'days' => '3.00',
        ]);
    }

    public function test_employee_can_save_edit_delete_and_submit_a_draft(): void
    {
        Storage::fake('private');

        $employee = $this->actingEmployee();
        $leaveType = $this->createLeaveType();

        $component = Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-07')
            ->set('reason', 'Rencana cuti keluarga')
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->assertSet('draftId', fn (mixed $value): bool => is_int($value));

        $draftId = $component->get('draftId');

        $this->assertDatabaseHas('leave_requests', [
            'id' => $draftId,
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'status' => 'draft',
            'submitted_at' => null,
        ]);
        $this->assertDatabaseCount('leave_balance_entries', 0);

        $component
            ->set('reason', 'Rencana cuti keluarga diperbarui')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('leave_requests', 1);
        $this->assertDatabaseHas('leave_requests', [
            'id' => $draftId,
            'reason' => 'Rencana cuti keluarga diperbarui',
            'status' => 'draft',
        ]);

        $component
            ->call('submitDraft')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $draftId,
            'status' => 'submitted',
        ]);

        $component
            ->call('submitDraft')
            ->assertSet('formError', 'Draf sudah dikirim atau tidak dapat dikirim lagi.');

        $this->assertDatabaseCount('leave_requests', 1);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('startDate', '2026-12-08')
            ->set('endDate', '2026-12-09')
            ->set('reason', 'Draft yang dihapus')
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->call('deleteDraft')
            ->assertSet('draftId', null);

        $this->assertDatabaseMissing('leave_requests', [
            'employee_id' => $employee->id,
            'reason' => 'Draft yang dihapus',
        ]);
    }

    public function test_draft_is_editable_only_by_its_owner(): void
    {
        $ownerUser = User::factory()->create();
        $owner = Employee::factory()->create([
            'user_id' => $ownerUser->id,
            'is_active' => true,
        ]);
        $otherUser = User::factory()->create();
        Employee::factory()->create([
            'user_id' => $otherUser->id,
            'is_active' => true,
        ]);
        $leaveType = $this->createLeaveType();

        $draft = LeaveRequest::factory()->create([
            'employee_id' => $owner->id,
            'leave_type_id' => $leaveType->id,
            'reason' => 'Draft milik pemilik',
            'status' => RequestStatus::Draft,
            'submitted_at' => null,
        ]);

        $this->actingAs($ownerUser)
            ->get(route('leave-requests.draft', ['draft' => $draft->id]))
            ->assertOk()
            ->assertSee('Draft milik pemilik');

        $this->actingAs($otherUser)
            ->get(route('leave-requests.draft', ['draft' => $draft->id]))
            ->assertNotFound();
    }

    public function test_form_requires_a_reason(): void
    {
        $this->actingEmployee();
        $leaveType = $this->createLeaveType();

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-07')
            ->call('save')
            ->assertHasErrors('reason');
    }

    public function test_guest_is_redirected_and_admin_without_employee_profile_is_denied_from_the_form(): void
    {
        $this->get('/pengajuan/baru')->assertRedirect('/login');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/pengajuan/baru')
            ->assertForbidden();
    }

    public function test_required_attachment_is_stored_on_private_disk(): void
    {
        Storage::fake('private');

        $employee = $this->actingEmployee();
        $leaveType = $this->createLeaveType([
            'attachment_requirement' => AttachmentRequirement::Required,
        ]);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-07')
            ->set('reason', 'Keperluan keluarga')
            ->set('attachment', UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('leave-requests.show', ['leaveRequest' => LeaveRequest::query()->value('id')]));

        $document = Document::query()->firstOrFail();

        $this->assertSame('private', $document->disk);
        $this->assertSame('surat.pdf', $document->original_name);
        $this->assertTrue(Storage::disk('private')->exists($document->path));
        $this->assertDatabaseHas('leave_requests', [
            'employee_id' => $employee->id,
            'attachment_document_id' => $document->id,
        ]);
    }

    public function test_attachment_type_and_size_are_validated(): void
    {
        Storage::fake('private');

        $this->actingEmployee();
        $leaveType = $this->createLeaveType([
            'attachment_requirement' => AttachmentRequirement::Required,
        ]);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-07')
            ->set('reason', 'Keperluan keluarga')
            ->set('attachment', UploadedFile::fake()->create('catatan.txt', 100, 'text/plain'))
            ->call('save')
            ->assertHasErrors('attachment');

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-07')
            ->set('reason', 'Keperluan keluarga')
            ->set('attachment', UploadedFile::fake()->create('surat.pdf', 6000, 'application/pdf'))
            ->call('save')
            ->assertHasErrors('attachment');
    }

    public function test_failed_submission_deletes_uploaded_document(): void
    {
        Storage::fake('private');

        $this->actingEmployee();
        $leaveType = $this->createLeaveType([
            'attachment_requirement' => AttachmentRequirement::Required,
        ]);

        $this->mock(LeaveRequestContract::class, function (MockInterface $mock): void {
            $mock->shouldReceive('preview')
                ->andReturn(new LeaveRequestPreviewData(true, 3.0, null, null, null, null));
            $mock->shouldReceive('submit')
                ->once()
                ->andThrow(new UnexpectedValueException('Saldo cuti tidak mencukupi.'));
        });

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-07')
            ->set('reason', 'Keperluan keluarga')
            ->set('attachment', UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('formError', 'Saldo cuti tidak mencukupi.');

        $this->assertDatabaseCount('documents', 0);
        $this->assertDatabaseCount('leave_requests', 0);
        $this->assertSame([], Storage::disk('private')->allFiles('leave-attachments'));
    }

    public function test_summary_uses_domain_preview_metrics(): void
    {
        $employee = $this->actingEmployee();
        $leaveType = $this->createLeaveType([
            'deducts_balance' => true,
            'quota_limit' => 5,
            'quota_period' => QuotaPeriod::Month,
        ]);
        LeaveBalanceEntry::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'entry_type' => LeaveBalanceEntryType::Accrual,
            'amount_days' => 10.00,
            'effective_date' => '2026-01-01',
        ]);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-07')
            ->assertSee('Data siap diajukan.')
            ->assertSee('Sisa Saldo Setelah Pengajuan')
            ->assertSee('7.00 hari')
            ->assertSee('Sisa Kuota Setelah Pengajuan')
            ->assertSee('2.00 Hari');
    }

    public function test_late_arrival_input_is_required_and_saved(): void
    {
        $employee = $this->actingEmployee();
        $leaveType = LeaveType::factory()->lateArrival()->create(['allows_backdating' => true]);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-04')
            ->set('reason', 'Keperluan keluarga')
            ->assertSee('Jam Tiba')
            ->call('save')
            ->assertHasErrors('arrivalTime');

        $this->assertDatabaseCount('leave_requests', 0);

        Livewire::test(LeaveRequestForm::class)
            ->set('leaveTypeId', $leaveType->id)
            ->set('startDate', '2026-12-04')
            ->set('endDate', '2026-12-04')
            ->set('reason', 'Keperluan keluarga')
            ->set('arrivalTime', '12:30')
            ->call('save')
            ->assertHasErrors('arrivalTime')
            ->set('arrivalTime', '11:45')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('leave-requests.show', ['leaveRequest' => LeaveRequest::query()->value('id')]));

        $request = LeaveRequest::query()->firstOrFail();

        $this->assertSame('11:45', substr((string) $request->getAttribute('arrival_time'), 0, 5));
    }

    /**
     * @param  array<string, mixed>  $employeeAttributes
     */
    private function actingEmployee(array $employeeAttributes = []): Employee
    {
        $user = User::factory()->create();
        $employee = Employee::factory()->create(array_merge([
            'user_id' => $user->id,
            'is_active' => true,
        ], $employeeAttributes));
        $this->actingAs($user);

        return $employee;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createLeaveType(array $overrides = []): LeaveType
    {
        return LeaveType::factory()->create(array_merge([
            'unit' => LeaveUnit::Day,
            'day_count_mode' => DayCountMode::WorkingDay,
            'deducts_balance' => false,
            'attachment_requirement' => AttachmentRequirement::None,
            'min_notice_days' => 0,
            'allows_backdating' => true,
            'is_active' => true,
        ], $overrides));
    }
}
