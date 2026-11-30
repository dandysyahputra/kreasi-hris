<?php

declare(strict_types=1);

namespace Modules\Employee\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Employee\Actions\EmployeeRepository;
use Modules\Employee\Contracts\EmployeeContract;

final class EmployeeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EmployeeContract::class, EmployeeRepository::class);
    }

    public function boot(): void {}
}
