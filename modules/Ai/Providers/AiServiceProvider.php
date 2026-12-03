<?php

declare(strict_types=1);

namespace Modules\Ai\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Ai\Contracts\AiLeaveRequestPrefillContract;
use Modules\Ai\Actions\LocalLeaveRequestPrefillProvider;

final class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AiLeaveRequestPrefillContract::class, LocalLeaveRequestPrefillProvider::class);
    }

    public function boot(): void {}
}
