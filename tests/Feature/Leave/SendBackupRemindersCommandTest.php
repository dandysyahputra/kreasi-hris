<?php

declare(strict_types=1);

namespace Tests\Feature\Leave;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Modules\Employee\Models\Employee;
use Modules\Leave\Enums\BackupStatus;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Modules\Notification\Notifications\LeaveRequestNotification;
use Tests\TestCase;

final class SendBackupRemindersCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_command_sends_daily_reminder_once_for_accepted_backup_assignments(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-01 09:00:00', (string) config('app.display_timezone')));
        Notification::fake();

        $backupUser = User::factory()->create();
        $backup = Employee::factory()->for($backupUser)->create(['is_active' => true]);
        $requester = Employee::factory()->create(['is_active' => true]);
        $leaveType = LeaveType::factory()->create();
        $request = LeaveRequest::factory()->create([
            'employee_id' => $requester->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-02 00:00:00',
            'end_date' => '2026-12-02',
            'status' => RequestStatus::Approved,
            'backup_employee_id' => $backup->id,
            'backup_status' => BackupStatus::Accepted,
            'backup_reminded_at' => null,
        ]);

        $this->assertSame(
            '2026-12-01',
            CarbonImmutable::today((string) config('app.display_timezone'))->toDateString(),
        );
        $this->assertDatabaseHas('leave_requests', [
            'id' => $request->id,
            'start_date' => '2026-12-02 00:00:00',
            'status' => RequestStatus::Approved->value,
            'backup_employee_id' => $backup->id,
            'backup_status' => BackupStatus::Accepted->value,
            'backup_reminded_at' => null,
        ]);
        $this->assertArrayHasKey('leave:send-backup-reminders', Artisan::all());
        $this->assertSame(0, Artisan::call('leave:send-backup-reminders', ['--date' => '2026-12-01']));
        $this->assertStringContainsString('Pengingat terkirim ke 1 pengganti.', Artisan::output());
        Notification::assertSentTo($backupUser, LeaveRequestNotification::class);
        $this->assertNotNull($request->fresh()->getAttribute('backup_reminded_at'));

        $this->assertSame(0, Artisan::call('leave:send-backup-reminders', ['--date' => '2026-12-01']));
        $this->assertStringContainsString('Pengingat terkirim ke 0 pengganti.', Artisan::output());
    }
}
