<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Modules\Ai\Contracts\AiLeaveRequestPrefillContract;
use Modules\Ai\DTOs\AiLeaveRequestPrefillData;
use Modules\Employee\Models\Employee;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;

it('requires an employee to confirm a fake AI prefill before creating a request', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 10:00:00', (string) config('app.display_timezone')));
    Http::preventStrayRequests();

    $user = User::factory()->create([
        'email' => 'browser.ai@example.test',
        'password' => 'password',
    ]);
    Employee::factory()->for($user)->create(['is_active' => true]);
    $leaveType = LeaveType::factory()->create([
        'code' => 'BROWSER_AI_LEAVE',
        'name' => 'Izin Keperluan Keluarga',
        'deducts_balance' => false,
    ]);

    $provider = new class implements AiLeaveRequestPrefillContract
    {
        /**
         * @var list<array{message: string, today: string, availableLeaveTypes: list<array{code: string, name: string}>}>
         */
        public array $calls = [];

        /**
         * @param  list<array{code: string, name: string}>  $availableLeaveTypes
         */
        public function prefill(string $message, string $today, array $availableLeaveTypes = []): AiLeaveRequestPrefillData
        {
            $this->calls[] = [
                'message' => $message,
                'today' => $today,
                'availableLeaveTypes' => $availableLeaveTypes,
            ];

            return new AiLeaveRequestPrefillData(
                leaveTypeCode: 'BROWSER_AI_LEAVE',
                startDate: '2026-12-15',
                endDate: '2026-12-16',
                arrivalTime: null,
            );
        }
    };

    $this->app->instance(AiLeaveRequestPrefillContract::class, $provider);

    $page = visit('/login');

    $page->fill('#email', 'browser.ai@example.test')
        ->fill('#password', 'password')
        ->click('Masuk')
        ->assertUrlIs('/beranda')
        ->fill('#aiMessage', 'izin keluarga tanggal 15 sampai 16 Desember')
        ->click('Isi Formulir')
        ->assertUrlIs('/pengajuan')
        ->assertSee('Saran dari teks telah diisi')
        ->assertSee('Izin Keperluan Keluarga')
        ->assertValue('#startDate', '2026-12-15')
        ->assertValue('#endDate', '2026-12-16');

    $this->assertDatabaseCount('leave_requests', 0);
    expect($provider->calls)->toBe([[
        'message' => 'izin keluarga tanggal 15 sampai 16 Desember',
        'today' => '2026-12-03',
        'availableLeaveTypes' => [[
            'code' => 'BROWSER_AI_LEAVE',
            'name' => 'Izin Keperluan Keluarga',
        ]],
    ]]);

    $page->fill('#reason', 'Keperluan keluarga yang sudah dikonfirmasi.')
        ->click('Ajukan Pengajuan')
        ->assertSee('Detail Pengajuan');

    $request = LeaveRequest::query()->sole();

    $this->assertDatabaseHas('leave_requests', [
        'id' => $request->id,
        'employee_id' => Employee::query()->where('user_id', $user->id)->value('id'),
        'leave_type_id' => $leaveType->id,
        'status' => 'submitted',
    ]);
});
