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
        Storage::disk('private')->assertExists($document->path);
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
        Storage::disk('private')->assertDirectoryEmpty('leave-attachments');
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

    private function actingEmployee(): Employee
    {
        $user = User::factory()->create();
        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'is_active' => true,
        ]);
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
