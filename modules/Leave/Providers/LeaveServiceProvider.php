<?php

declare(strict_types=1);

namespace Modules\Leave\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Employee\Events\EmployeeChanged;
use Modules\Identity\Events\UserChanged;
use Modules\Leave\Actions\AnnualEntitlementService;
use Modules\Leave\Actions\HolidayCalendarRepository;
use Modules\Leave\Actions\LeaveBalanceRepository;
use Modules\Leave\Actions\LeaveDayCalculator;
use Modules\Leave\Actions\LeaveRequestService;
use Modules\Leave\Actions\LeaveTypeRepository;
use Modules\Leave\Actions\RecordAuditLog;
use Modules\Leave\Console\GrantAnnualEntitlementsCommand;
use Modules\Leave\Console\SendBackupRemindersCommand;
use Modules\Leave\Console\SyncHolidaysCommand;
use Modules\Leave\Contracts\AnnualEntitlementContract;
use Modules\Leave\Contracts\HolidayCalendarContract;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\Contracts\LeaveDayCalculatorContract;
use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\Contracts\RecordAuditLogContract;
use Modules\Leave\Listeners\RecordEmployeeChange;
use Modules\Leave\Listeners\RecordUserChange;
use Modules\Leave\Models\LeaveEntitlementRule;
use Modules\Leave\Models\LeaveType;
use Modules\Leave\Observers\LeaveEntitlementRuleObserver;
use Modules\Leave\Observers\LeaveTypeObserver;

final class LeaveServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RecordAuditLogContract::class, RecordAuditLog::class);
        $this->app->bind(LeaveTypeContract::class, LeaveTypeRepository::class);
        $this->app->bind(LeaveBalanceContract::class, LeaveBalanceRepository::class);
        $this->app->bind(HolidayCalendarContract::class, HolidayCalendarRepository::class);
        $this->app->bind(LeaveDayCalculatorContract::class, LeaveDayCalculator::class);
        $this->app->bind(LeaveRequestContract::class, LeaveRequestService::class);
        $this->app->bind(AnnualEntitlementContract::class, AnnualEntitlementService::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                GrantAnnualEntitlementsCommand::class,
                SendBackupRemindersCommand::class,
                SyncHolidaysCommand::class,
            ]);
        }
    }

    public function boot(): void
    {
        LeaveEntitlementRule::observe(LeaveEntitlementRuleObserver::class);
        LeaveType::observe(LeaveTypeObserver::class);

        Event::listen(EmployeeChanged::class, RecordEmployeeChange::class);
        Event::listen(UserChanged::class, RecordUserChange::class);
    }
}
