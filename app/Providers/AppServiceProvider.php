<?php

declare(strict_types=1);

namespace App\Providers;

use App\Policies\EmployeePolicy;
use App\Policies\LeaveEntitlementRulePolicy;
use App\Policies\LeaveRequestAdminPolicy;
use App\Policies\LeaveTypePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Employee\Models\Employee;
use Modules\Leave\Models\LeaveEntitlementRule;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(LeaveType::class, LeaveTypePolicy::class);
        Gate::policy(LeaveEntitlementRule::class, LeaveEntitlementRulePolicy::class);
        Gate::policy(LeaveRequest::class, LeaveRequestAdminPolicy::class);
    }
}
