<?php

declare(strict_types=1);

namespace Tests\Feature\Portal;

use App\Livewire\Beranda;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Ai\Contracts\AiLeaveRequestPrefillContract;
use Modules\Ai\DTOs\AiLeaveRequestPrefillData;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Database\Seeders\LeaveTypeSeeder;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveBalanceEntry;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use RuntimeException;
use Tests\TestCase;

final class BerandaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2026-12-02 09:00:00');
        $this->seed(LeaveTypeSeeder::class);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_beranda_only_shows_the_logged_in_employee_data(): void
    {
        $userA = User::factory()->create(['name' => 'Karyawan A']);
        $employeeA = Employee::factory()->for($userA)->create();
        $userB = User::factory()->create(['name' => 'Karyawan B']);
        $employeeB = Employee::factory()->for($userB)->create();

        $annualLeave = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();
        $lateArrival = LeaveType::query()->where('code', 'LATE_ARRIVAL')->firstOrFail();

        LeaveBalanceEntry::factory()->create([
            'employee_id' => $employeeA->id,
            'leave_type_id' => $annualLeave->id,
            'amount_days' => 12,
        ]);

        LeaveBalanceEntry::factory()->create([
            'employee_id' => $employeeB->id,
            'leave_type_id' => $annualLeave->id,
            'amount_days' => 20,
        ]);

        LeaveRequest::factory()->create([
            'employee_id' => $employeeA->id,
            'leave_type_id' => $annualLeave->id,
            'status' => RequestStatus::Submitted->value,
            'reason' => 'Alasan rahasia milik A',
            'submitted_at' => CarbonImmutable::parse('2026-12-01 09:00:00'),
        ]);

        $otherRequest = LeaveRequest::factory()->create([
            'employee_id' => $employeeB->id,
            'leave_type_id' => $lateArrival->id,
            'status' => RequestStatus::Submitted->value,
            'reason' => 'Alasan rahasia milik B',
            'submitted_at' => CarbonImmutable::parse('2026-12-01 10:00:00'),
        ]);

        LeaveRequest::factory()->count(4)->create([
            'employee_id' => $employeeB->id,
            'leave_type_id' => $lateArrival->id,
            'status' => RequestStatus::Submitted->value,
            'submitted_at' => CarbonImmutable::parse('2026-11-30 10:00:00'),
        ]);

        $this->actingAs($userA)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Karyawan A')
            ->assertDontSee('Karyawan B')
            ->assertSeeText('12.00 hari')
            ->assertDontSeeText('20.00 hari')
            ->assertSee('Kuota Datang Terlambat')
            ->assertSeeText('3 dari 3 kali')
            ->assertSeeText('1 pengajuan')
            ->assertDontSeeText('5 pengajuan')
            ->assertSeeText('Disetujui 0 · Ditolak 0')
            ->assertDontSee('Alasan rahasia milik A')
            ->assertDontSee('Alasan rahasia milik B')
            ->assertDontSee(route('leave-requests.show', ['leaveRequest' => $otherRequest->id]), false);
    }

    public function test_recent_requests_show_only_the_latest_five_owned_requests(): void
    {
        $user = User::factory()->create();
        $employee = Employee::factory()->for($user)->create();
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();

        $requests = collect(range(1, 6))->map(fn (int $day): LeaveRequest => LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted->value,
            'submitted_at' => CarbonImmutable::parse('2026-11-0'.$day.' 09:00:00'),
        ]));

        $response = $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSeeText('Pengajuan Terbaru')
            ->assertSee('Diajukan');

        foreach ($requests->slice(1) as $request) {
            $response->assertSee(route('leave-requests.show', ['leaveRequest' => $request->id]), false);
        }

        $response->assertDontSee(route('leave-requests.show', ['leaveRequest' => $requests->first()->id]), false);

        $this->assertSame(5, preg_match_all('/\/pengajuan\/\d+/', $response->getContent()));
    }

    public function test_employee_without_employee_profile_sees_an_empty_state(): void
    {
        $user = User::factory()->create(['name' => 'Tanpa Profil']);

        $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Tanpa Profil')
            ->assertSee('Profil karyawan belum tersedia')
            ->assertSee(route('account.show'), false)
            ->assertDontSee('Ajukan pengajuan')
            ->assertDontSee('Saldo Cuti Tahunan')
            ->assertDontSee('Kuota Datang Terlambat')
            ->assertDontSee('Pintasan')
            ->assertDontSee('Pengajuan Terbaru')
            ->assertDontSee('Persetujuan Tim');
    }

    public function test_employee_without_requests_sees_the_requests_empty_state(): void
    {
        $user = User::factory()->create();
        Employee::factory()->for($user)->create();

        $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Saldo Cuti Tahunan')
            ->assertSeeText('0.00 hari')
            ->assertSee('Pengajuan Terbaru')
            ->assertSee('Belum ada pengajuan')
            ->assertSee('Ajukan sekarang');
    }

    public function test_beranda_shows_pending_backup_details_and_response_actions(): void
    {
        $backupUser = User::factory()->create(['name' => 'Dedi']);
        $backup = Employee::factory()->for($backupUser)->create();
        $requesterUser = User::factory()->create(['name' => 'Rina']);
        $requester = Employee::factory()->for($requesterUser)->create();
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();

        LeaveRequest::factory()->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-11',
            'backup_employee_id' => $backup->id,
            'backup_status' => 'pending',
            'handover_note' => 'Lanjutkan pemeriksaan materi cetak.',
            'status' => RequestStatus::Submitted->value,
        ]);
        LeaveRequest::factory()->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $leaveType->id,
            'backup_employee_id' => $backup->id,
            'backup_status' => 'accepted',
            'status' => RequestStatus::Approved->value,
        ]);

        $html = $this->actingAs($backupUser)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Permintaan menjadi pengganti')
            ->assertSeeText('1 menunggu')
            ->assertSee('Rina')
            ->assertSee('Cuti Tahunan')
            ->assertSee('Lanjutkan pemeriksaan materi cetak.')
            ->assertSee('Terima')
            ->assertSee('Tolak')
            ->assertDontSee('belum tersedia')
            ->getContent();

        $this->assertStringNotContainsString('Alasan rahasia', $html);
    }

    public function test_ai_prefill_starts_on_beranda_and_redirects_without_creating_request(): void
    {
        $user = User::factory()->create();
        Employee::factory()->for($user)->create();

        Livewire::actingAs($user)
            ->test(Beranda::class)
            ->set('aiMessage', 'besok saya izin datang terlambat sampai jam 10')
            ->call('prefillFromAi')
            ->assertRedirect(route('leave-requests.create'));

        $this->assertDatabaseCount('leave_requests', 0);
        $this->assertSame('LATE_ARRIVAL', session('ai_prefill.leaveTypeCode') ?? null);
    }

    public function test_ai_prefill_leaves_arrival_time_limits_to_leave_type_configuration(): void
    {
        $user = User::factory()->create();
        Employee::factory()->for($user)->create();
        $leaveType = LeaveType::factory()->create([
            'code' => 'CUSTOM_ARRIVAL',
            'name' => 'Izin Datang Fleksibel',
            'requires_arrival_time' => true,
            'latest_arrival_time' => '17:00',
        ]);

        $this->app->instance(
            AiLeaveRequestPrefillContract::class,
            new class implements AiLeaveRequestPrefillContract
            {
                /**
                 * @param  list<array{code: string, name: string}>  $availableLeaveTypes
                 */
                public function prefill(
                    string $message,
                    string $today,
                    array $availableLeaveTypes = [],
                ): AiLeaveRequestPrefillData {
                    return new AiLeaveRequestPrefillData(
                        leaveTypeCode: 'CUSTOM_ARRIVAL',
                        startDate: '2026-12-03',
                        endDate: '2026-12-03',
                        arrivalTime: '13:00',
                    );
                }
            },
        );

        Livewire::actingAs($user)
            ->test(Beranda::class)
            ->set('aiMessage', 'izin datang jam 13')
            ->call('prefillFromAi')
            ->assertRedirect(route('leave-requests.create'));

        $this->assertSame($leaveType->id, session('ai_prefill.leaveTypeId'));
        $this->assertSame('13:00', session('ai_prefill.arrivalTime'));
        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_ai_prefill_failure_keeps_manual_form_available_without_creating_request(): void
    {
        $user = User::factory()->create();
        Employee::factory()->for($user)->create();

        $this->app->instance(
            AiLeaveRequestPrefillContract::class,
            new class implements AiLeaveRequestPrefillContract
            {
                /**
                 * @param  list<array{code: string, name: string}>  $availableLeaveTypes
                 */
                public function prefill(
                    string $message,
                    string $today,
                    array $availableLeaveTypes = [],
                ): AiLeaveRequestPrefillData {
                    throw new RuntimeException('Provider unavailable.');
                }
            },
        );

        Livewire::actingAs($user)
            ->test(Beranda::class)
            ->set('aiMessage', 'cuti tahunan besok')
            ->call('prefillFromAi')
            ->assertSee('Saran AI belum tersedia. Isi formulir secara manual.')
            ->assertSee('Isi formulir manual')
            ->assertSee(route('leave-requests.create'), false);

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_quick_actions_point_to_existing_routes(): void
    {
        $user = User::factory()->create();
        Employee::factory()->for($user)->create();

        $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Ajukan Cuti')
            ->assertSee('Ajukan Izin/Sakit')
            ->assertSee('Riwayat Pengajuan')
            ->assertSee(route('leave-requests.create'), false)
            ->assertSee(route('leave-requests.index'), false);

        $this->actingAs($user)->get(route('leave-requests.create'))->assertOk();
        $this->actingAs($user)->get(route('leave-requests.index'))->assertOk();
    }

    public function test_approver_sees_pending_approval_count(): void
    {
        $approverUser = User::factory()->create(['role' => UserRole::Employee]);
        $approver = Employee::factory()->for($approverUser)->create();
        $reportUser = User::factory()->create(['role' => UserRole::Employee]);
        $report = Employee::factory()->for($reportUser)->create(['approver_id' => $approver->id]);
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();

        LeaveRequest::factory()->count(2)->create([
            'employee_id' => $report->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted,
            'submitted_at' => CarbonImmutable::parse('2026-12-02 09:00:00'),
        ]);

        $this->actingAs($approverUser)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Persetujuan Tim')
            ->assertSeeText('2 pengajuan menunggu')
            ->assertSee('Pengajuan tertua menunggu keputusan')
            ->assertSee('Maksimal lima pengajuan')
            ->assertSee(route('approvals.inbox'), false);
    }

    public function test_employee_without_direct_reports_does_not_see_the_approval_link(): void
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        Employee::factory()->for($user)->create();

        $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertDontSee('Persetujuan Tim')
            ->assertDontSee('Buka Persetujuan')
            ->assertDontSee(route('approvals.inbox'), false);
    }

    public function test_beranda_query_count_does_not_grow_with_request_history(): void
    {
        $user = User::factory()->create();
        $employee = Employee::factory()->for($user)->create();
        $leaveType = LeaveType::query()->where('code', 'ANNUAL_LEAVE')->firstOrFail();

        LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted->value,
            'submitted_at' => CarbonImmutable::parse('2026-11-30 09:00:00'),
        ]);

        $baseline = $this->countQueriesFor(fn () => $this->actingAs($user)->get(route('portal.dashboard'))->assertOk());

        LeaveRequest::factory()->count(20)->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'status' => RequestStatus::Submitted->value,
            'submitted_at' => CarbonImmutable::parse('2026-11-29 09:00:00'),
        ]);

        $afterMoreHistory = $this->countQueriesFor(fn () => $this->actingAs($user)->get(route('portal.dashboard'))->assertOk());

        $this->assertSame($baseline, $afterMoreHistory);
        $this->assertLessThanOrEqual(20, $afterMoreHistory);
    }

    private function countQueriesFor(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $callback();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
