<?php

declare(strict_types=1);

namespace Modules\Leave\Console;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Leave\Enums\BackupStatus;
use Modules\Leave\Enums\RequestStatus;
use Modules\Leave\Models\LeaveRequest;
use Modules\Notification\Contracts\SendLeaveBackupReminderContract;
use Modules\Notification\DTOs\LeaveNotificationRecipientData;

final class SendBackupRemindersCommand extends Command
{
    protected $signature = 'leave:send-backup-reminders {--date= : Tanggal referensi (Y-m-d), default besok}';

    protected $description = 'Kirim pengingat H-1 ke pengganti untuk pengajuan yang disetujui dan dimulai besok.';

    public function handle(
        EmployeeContract $employees,
        SendLeaveBackupReminderContract $reminders,
    ): int {
        $dateOption = $this->option('date');
        $tomorrow = is_string($dateOption) && $dateOption !== ''
            ? CarbonImmutable::parse($dateOption)->addDay()
            : CarbonImmutable::today((string) config('app.display_timezone'))->addDay();

        $startOfDay = $tomorrow->startOfDay();
        $endOfDay = $tomorrow->endOfDay();

        $models = LeaveRequest::query()
            ->where('status', RequestStatus::Approved->value)
            ->where('start_date', '<=', $endOfDay->toDateTimeString())
            ->where('end_date', '>=', $startOfDay->toDateTimeString())
            ->whereNotNull('backup_employee_id')
            ->where('backup_status', BackupStatus::Accepted->value)
            ->whereNull('backup_reminded_at')
            ->get()
            ->all();

        $count = 0;

        foreach ($models as $model) {
            $backup = $employees->findById((int) $model->getAttribute('backup_employee_id'));

            if ($backup === null || ! $backup->isActive) {
                continue;
            }

            $sent = $reminders->send(
                new LeaveRequestEventData(
                    requestId: (int) $model->getKey(),
                    employeeId: (int) $model->getAttribute('employee_id'),
                    leaveTypeId: (int) $model->getAttribute('leave_type_id'),
                    status: RequestStatus::Approved,
                    decisionId: null,
                    actorUserId: null,
                ),
                new LeaveNotificationRecipientData(
                    userId: $backup->userId,
                    email: $backup->email,
                    name: $backup->name,
                ),
            );

            if (! $sent) {
                continue;
            }

            $model->setAttribute('backup_reminded_at', CarbonImmutable::now());
            $model->save();

            $count++;
        }

        $this->info(sprintf('Pengingat terkirim ke %d pengganti.', $count));

        return self::SUCCESS;
    }
}
