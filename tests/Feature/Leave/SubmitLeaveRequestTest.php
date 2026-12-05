<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Modules\Employee\Models\Employee;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Database\Seeders\LeaveTypeSeeder;
use Modules\Leave\DTOs\SubmitLeaveRequestData;
use Modules\Leave\Enums\AttachmentRequirement;
use Modules\Leave\Enums\DayCountMode;
use Modules\Leave\Enums\LeaveBalanceEntryType;
use Modules\Leave\Enums\LeaveUnit;
use Modules\Leave\Enums\QuotaPeriod;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\Holiday;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class SubmitLeaveRequestTest extends TestCase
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

    public function test_submits_request_with_three_working_days_and_audit_entry(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType();

        $request = $this->app->make(LeaveRequestContract::class)->submit(
            $this->submitData($employee, $leaveType),
        );

        $this->assertSame(3.0, $request->days);
        $this->assertSame(RequestStatus::Submitted, $request->status);
        $this->assertNotNull($request->submittedAt);
        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted->value,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave_request.submitted',
            'auditable_type' => LeaveRequest::class,
            'auditable_id' => $request->id,
        ]);
    }

    public function test_annual_leave_factory_type_can_be_submitted_against_ledger_balance(): void
    {
        $employee = Employee::factory()->create(['join_date' => '2026-01-01']);
        $leaveType = LeaveType::factory()->annual()->create();
        LeaveBalanceEntry::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'entry_type' => LeaveBalanceEntryType::Accrual,
            'amount_days' => 6.00,
            'effective_date' => '2026-01-01',
        ]);

        $request = $this->app->make(LeaveRequestContract::class)->submit(
            $this->submitData($employee, $leaveType),
        );

        $this->assertSame(3.0, $request->days);
        $this->assertSame(RequestStatus::Submitted, $request->status);
        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted->value,
        ]);
    }

    public function test_seeded_annual_leave_type_can_be_submitted_against_ledger_balance(): void
    {
        $this->app->make(LeaveTypeSeeder::class)->run();
        $employee = Employee::factory()->create(['join_date' => '2026-01-01']);
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();
        LeaveBalanceEntry::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'entry_type' => LeaveBalanceEntryType::Accrual,
            'amount_days' => 6.00,
            'effective_date' => '2026-01-01',
        ]);

        $request = $this->app->make(LeaveRequestContract::class)->submit(
            $this->submitData($employee, $leaveType),
        );

        $this->assertSame(3.0, $request->days);
        $this->assertSame(RequestStatus::Submitted, $request->status);
        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted->value,
        ]);
    }

    public function test_active_holiday_reduces_working_days(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType();
        Holiday::factory()->create([
            'date' => '2026-12-07',
            'name' => 'Libur Uji',
            'is_active' => true,
        ]);

        $request = $this->app->make(LeaveRequestContract::class)->submit(
            $this->submitData($employee, $leaveType),
        );

        $this->assertSame(2.0, $request->days);
    }

    public function test_insufficient_balance_is_rejected(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType(['deducts_balance' => true]);
        LeaveBalanceEntry::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'entry_type' => LeaveBalanceEntryType::Accrual,
            'amount_days' => 2.00,
            'effective_date' => '2026-01-01',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Saldo cuti tidak mencukupi.');

        $this->app->make(LeaveRequestContract::class)->submit(
            $this->submitData($employee, $leaveType),
        );
    }

    public function test_overlapping_request_is_rejected(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType();
        $requests = $this->app->make(LeaveRequestContract::class);
        $requests->submit($this->submitData($employee, $leaveType));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Pengajuan bertabrakan dengan pengajuan lain.');

        $requests->submit($this->submitData($employee, $leaveType, '2026-12-06', '2026-12-08'));
    }

    public function test_required_attachment_is_enforced(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType([
            'attachment_requirement' => AttachmentRequirement::Required,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Lampiran wajib untuk jenis ini.');

        $this->app->make(LeaveRequestContract::class)->submit(
            $this->submitData($employee, $leaveType),
        );
    }

    public function test_backdating_is_rejected_when_not_allowed(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType(['allows_backdating' => false]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Pengajuan mundur tidak diizinkan untuk jenis ini.');

        $this->app->make(LeaveRequestContract::class)->submit(
            $this->submitData($employee, $leaveType, '2026-11-29', '2026-11-29'),
        );
    }

    public function test_preview_returns_days_balance_and_quota_without_persisting(): void
    {
        $employee = Employee::factory()->create(['join_date' => '2026-01-01']);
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

        $preview = $this->app->make(LeaveRequestContract::class)->preview(
            $this->submitData($employee, $leaveType),
        );

        $this->assertTrue($preview->valid);
        $this->assertSame(3.0, $preview->days);
        $this->assertSame(10.0, $preview->balanceBefore);
        $this->assertSame(7.0, $preview->balanceAfter);
        $this->assertSame(0.0, $preview->quotaUsed);
        $this->assertSame(2.0, $preview->quotaRemaining);
        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_employee_cannot_preview_or_submit_a_request_for_another_employee(): void
    {
        $owner = Employee::factory()->create();
        $actor = Employee::factory()->create();
        $leaveType = $this->createLeaveType();
        $requests = $this->app->make(LeaveRequestContract::class);
        $data = $this->submitData(
            $owner,
            $leaveType,
            actorUserId: (int) $actor->user_id,
        );

        $preview = $requests->preview($data);

        $this->assertFalse($preview->valid);
        $this->assertSame(
            'Pengajuan harus diajukan oleh pemilik profil karyawan yang aktif.',
            $preview->errors['formError'] ?? null,
        );

        expect(fn (): mixed => $requests->submit($data))
            ->toThrow(InvalidArgumentException::class, 'Pengajuan harus diajukan oleh pemilik profil karyawan yang aktif.');

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_employee_cannot_save_a_draft_for_another_employee(): void
    {
        $owner = Employee::factory()->create();
        $actor = Employee::factory()->create();
        $leaveType = $this->createLeaveType();
        $data = $this->submitData(
            $owner,
            $leaveType,
            actorUserId: (int) $actor->user_id,
        );

        expect(fn (): mixed => $this->app->make(LeaveRequestContract::class)->saveDraft($data))
            ->toThrow(InvalidArgumentException::class, 'Pengajuan harus diajukan oleh pemilik profil karyawan yang aktif.');

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_monthly_quota_counts_submitted_and_approved_requests(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType([
            'quota_limit' => 3,
            'quota_period' => QuotaPeriod::Month,
        ]);
        LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-01',
            'days' => 1,
            'status' => RequestStatus::Approved,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Kuota jenis ini tidak mencukupi.');

        $this->app->make(LeaveRequestContract::class)->submit(
            $this->submitData($employee, $leaveType),
        );
    }

    public function test_monthly_occurrence_type_blocks_a_second_request_on_the_same_day(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = LeaveType::factory()->lateArrival()->create();
        LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-04',
            'end_date' => '2026-12-04',
            'days' => 1,
            'status' => RequestStatus::Submitted,
        ]);

        $preview = $this->app->make(LeaveRequestContract::class)->preview(
            $this->submitData($employee, $leaveType, '2026-12-04', '2026-12-04', '10:00'),
        );

        $this->assertFalse($preview->valid);
        $this->assertSame('Jenis ini hanya boleh satu kejadian per hari.', $preview->errors['startDate'] ?? null);
    }

    public function test_rejected_and_cancelled_requests_do_not_consume_quota(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType([
            'quota_limit' => 3,
            'quota_period' => QuotaPeriod::Month,
        ]);

        foreach ([RequestStatus::Rejected, RequestStatus::Cancelled] as $status) {
            LeaveRequest::factory()->create([
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-01',
                'days' => 5,
                'status' => $status,
            ]);
        }

        $request = $this->app->make(LeaveRequestContract::class)->submit(
            $this->submitData($employee, $leaveType),
        );

        $this->assertSame(3.0, $request->days);
    }

    public function test_occurrence_quota_blocks_a_second_request_on_the_same_day(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType([
            'unit' => LeaveUnit::Occurrence,
            'day_count_mode' => DayCountMode::CalendarDay,
            'quota_limit' => 3,
            'quota_period' => QuotaPeriod::Occurrence,
        ]);
        LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-04',
            'end_date' => '2026-12-04',
            'days' => 1,
            'status' => RequestStatus::Submitted,
        ]);

        $this->assertSame(3, (int) $leaveType->getAttribute('quota_limit'));
        $this->assertSame(QuotaPeriod::Occurrence, $leaveType->getAttribute('quota_period'));
        $this->assertDatabaseHas('leave_requests', [
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-04 00:00:00',
            'status' => RequestStatus::Submitted->value,
        ]);

        $preview = $this->app->make(LeaveRequestContract::class)->preview(
            $this->submitData($employee, $leaveType, '2026-12-04', '2026-12-04'),
        );

        $this->assertFalse($preview->valid);
        $this->assertSame('Jenis ini hanya boleh satu kejadian per hari.', $preview->errors['startDate'] ?? null);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Jenis ini hanya boleh satu kejadian per hari.');

        $this->app->make(LeaveRequestContract::class)->submit(
            $this->submitData($employee, $leaveType, '2026-12-04', '2026-12-04'),
        );
    }

    public function test_minimum_tenure_is_enforced_from_join_date(): void
    {
        $employee = Employee::factory()->create(['join_date' => '2026-09-01']);
        $leaveType = $this->createLeaveType(['min_tenure_months' => 3]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Masa kerja minimal 3 bulan untuk jenis ini.');

        $this->app->make(LeaveRequestContract::class)->submit(
            $this->submitData($employee, $leaveType, '2026-11-30', '2026-11-30'),
        );
    }

    public function test_month_end_join_date_meets_minimum_tenure_without_overflow(): void
    {
        $employee = Employee::factory()->create(['join_date' => '2026-08-31']);
        $leaveType = $this->createLeaveType(['min_tenure_months' => 3]);

        $request = $this->app->make(LeaveRequestContract::class)->submit(
            $this->submitData($employee, $leaveType, '2026-11-30', '2026-12-01'),
        );

        $this->assertSame(2.0, $request->days);
    }

    public function test_minimum_notice_uses_signed_day_difference(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType(['min_notice_days' => 3]);
        $requests = $this->app->make(LeaveRequestContract::class);

        $tooSoon = $requests->preview($this->submitData($employee, $leaveType, '2026-12-02', '2026-12-02'));
        $onTime = $requests->preview($this->submitData($employee, $leaveType, '2026-12-03', '2026-12-03'));

        $this->assertFalse($tooSoon->valid);
        $this->assertSame('Pengajuan minimal H-3.', $tooSoon->errors['startDate']);
        $this->assertTrue($onTime->valid);
    }

    public function test_late_arrival_requires_and_validates_arrival_time(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = LeaveType::factory()->lateArrival()->create(['allows_backdating' => true]);
        $requests = $this->app->make(LeaveRequestContract::class);

        $missing = $requests->preview($this->submitData($employee, $leaveType, '2026-12-04', '2026-12-04'));
        $tooLate = $requests->preview($this->submitData($employee, $leaveType, '2026-12-04', '2026-12-04', '12:30'));
        $onTime = $requests->preview($this->submitData($employee, $leaveType, '2026-12-04', '2026-12-04', '11:45'));

        $this->assertSame('Jam tiba wajib diisi untuk jenis ini.', $missing->errors['arrivalTime']);
        $this->assertSame('Jam tiba paling lambat 12:00.', $tooLate->errors['arrivalTime']);
        $this->assertTrue($onTime->valid);
        $this->assertSame(1.0, $onTime->days);
        $this->assertSame(2.0, $onTime->quotaRemaining);

        $result = $requests->submit($this->submitData($employee, $leaveType, '2026-12-04', '2026-12-04', '11:45'));
        $request = LeaveRequest::query()->findOrFail($result->id);

        $this->assertSame('11:45', substr((string) $request->getAttribute('arrival_time'), 0, 5));
    }

    public function test_preview_rejects_a_leave_type_with_an_incomplete_quota_configuration(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType([
            'quota_limit' => 5,
            'quota_period' => null,
        ]);

        $preview = $this->app->make(LeaveRequestContract::class)->preview(
            $this->submitData($employee, $leaveType),
        );

        $this->assertFalse($preview->valid);
        $this->assertSame('Jenis pengajuan ini sedang tidak dapat digunakan. Silakan hubungi admin.', $preview->errors['leaveTypeId'] ?? null);
        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_preview_rejects_a_quota_period_without_a_quota_limit(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType([
            'quota_limit' => null,
            'quota_period' => QuotaPeriod::Month,
        ]);

        $preview = $this->app->make(LeaveRequestContract::class)->preview(
            $this->submitData($employee, $leaveType),
        );

        $this->assertFalse($preview->valid);
        $this->assertSame('Jenis pengajuan ini sedang tidak dapat digunakan. Silakan hubungi admin.', $preview->errors['leaveTypeId'] ?? null);
    }

    public function test_preview_rejects_a_required_arrival_time_policy_without_a_valid_limit(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType([
            'requires_arrival_time' => true,
            'latest_arrival_time' => null,
        ]);

        $preview = $this->app->make(LeaveRequestContract::class)->preview(
            $this->submitData($employee, $leaveType),
        );

        $this->assertFalse($preview->valid);
        $this->assertSame('Jenis pengajuan ini sedang tidak dapat digunakan. Silakan hubungi admin.', $preview->errors['leaveTypeId'] ?? null);
        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_preview_rejects_a_latest_arrival_time_after_noon(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = $this->createLeaveType([
            'requires_arrival_time' => true,
            'latest_arrival_time' => '12:01:00',
        ]);

        $preview = $this->app->make(LeaveRequestContract::class)->preview(
            $this->submitData($employee, $leaveType),
        );

        $this->assertFalse($preview->valid);
        $this->assertSame('Jenis pengajuan ini sedang tidak dapat digunakan. Silakan hubungi admin.', $preview->errors['leaveTypeId'] ?? null);
    }

    public function test_r6_late_arrival_must_use_one_date(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = LeaveType::factory()->lateArrival()->create();

        $preview = $this->app->make(LeaveRequestContract::class)->preview(
            $this->submitData($employee, $leaveType, '2026-12-04', '2026-12-05', '11:45'),
        );

        $this->assertFalse($preview->valid);
        $this->assertSame('Izin berbasis kejadian harus diajukan untuk satu tanggal.', $preview->errors['endDate']);
    }

    public function test_r6_late_arrival_allows_only_one_occurrence_per_day(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = LeaveType::factory()->lateArrival()->create();

        LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-04',
            'end_date' => '2026-12-04',
            'days' => 1,
            'status' => RequestStatus::Approved,
        ]);

        $preview = $this->app->make(LeaveRequestContract::class)->preview(
            $this->submitData($employee, $leaveType, '2026-12-04', '2026-12-04', '11:45'),
        );

        $this->assertFalse($preview->valid);
        $this->assertSame('Jenis ini hanya boleh satu kejadian per hari.', $preview->errors['startDate']);
    }

    public function test_r6_fourth_late_arrival_request_in_same_month_is_rejected(): void
    {
        $employee = Employee::factory()->create();
        $leaveType = LeaveType::factory()->lateArrival()->create();

        foreach (['2026-12-01', '2026-12-02', '2026-12-03'] as $date) {
            LeaveRequest::factory()->create([
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'start_date' => $date,
                'end_date' => $date,
                'days' => 1,
                'status' => RequestStatus::Approved,
            ]);
        }

        $requests = $this->app->make(LeaveRequestContract::class);
        $preview = $requests->preview($this->submitData(
            $employee,
            $leaveType,
            '2026-12-24',
            '2026-12-24',
            '11:45',
        ));

        $this->assertFalse($preview->valid);
        $this->assertSame('Kuota jenis ini tidak mencukupi.', $preview->errors['formError'] ?? null);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Kuota jenis ini tidak mencukupi.');

        $requests->submit($this->submitData(
            $employee,
            $leaveType,
            '2026-12-24',
            '2026-12-24',
            '11:45',
        ));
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

    private function submitData(
        Employee $employee,
        LeaveType $leaveType,
        string $startDate = '2026-12-04',
        string $endDate = '2026-12-07',
        ?string $arrivalTime = null,
        ?int $actorUserId = null,
    ): SubmitLeaveRequestData {
        return new SubmitLeaveRequestData(
            employeeId: (int) $employee->getKey(),
            leaveTypeId: (int) $leaveType->getKey(),
            startDate: CarbonImmutable::parse($startDate),
            endDate: CarbonImmutable::parse($endDate),
            reason: 'Keperluan keluarga',
            attachmentDocumentId: null,
            actorUserId: $actorUserId ?? (int) $employee->user_id,
            arrivalTime: $arrivalTime,
        );
    }
}
