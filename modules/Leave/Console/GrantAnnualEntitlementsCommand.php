<?php

declare(strict_types=1);

namespace Modules\Leave\Console;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Modules\Employee\Contracts\EmployeeContract;
use Modules\Leave\Actions\GrantAnnualEntitlement;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\Models\LeaveType;

final class GrantAnnualEntitlementsCommand extends Command
{
    protected $signature = 'leave:grant-annual-entitlements {--date= : Proses tanggal tertentu (Y-m-d)} {--type=ANNUAL_LEAVE : Kode jenis cuti}';

    protected $description = 'Grant leave entitlement entries based on employee tenure.';

    public function handle(
        EmployeeContract $employees,
        LeaveTypeContract $leaveTypes,
        GrantAnnualEntitlement $grant,
    ): int {
        $dateOption = $this->option('date');
        $asOfDate = is_string($dateOption) && $dateOption !== ''
            ? CarbonImmutable::parse($dateOption)
            : CarbonImmutable::today((string) config('app.display_timezone'));

        $leaveTypeOption = $this->option('type');
        $leaveTypeCode = is_string($leaveTypeOption) && $leaveTypeOption !== '' ? $leaveTypeOption : 'ANNUAL_LEAVE';
        $leaveTypeData = $leaveTypes->findByCode($leaveTypeCode);

        if ($leaveTypeData === null) {
            $this->error('Leave type not found: '.$leaveTypeCode);

            return self::FAILURE;
        }

        $leaveType = LeaveType::query()->findOrFail($leaveTypeData->id);
        $granted = 0;

        foreach ($employees->activeEmployees() as $employee) {
            if ($employee->joinDate === '') {
                continue;
            }

            $entry = $grant->handle(
                employeeId: $employee->id,
                joinDate: CarbonImmutable::parse($employee->joinDate),
                leaveType: $leaveType,
                asOfDate: $asOfDate,
            );

            if ($entry !== null) {
                $granted++;
            }
        }

        $this->info(sprintf('Granted %d entitlement entr%s.', $granted, $granted === 1 ? 'y' : 'ies'));

        return self::SUCCESS;
    }
}
