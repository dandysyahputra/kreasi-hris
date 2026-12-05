<?php

declare(strict_types=1);

namespace Modules\Ai\Providers;

use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Modules\Ai\Actions\LocalLeaveRequestPrefillProvider;
use Modules\Ai\Actions\OpenCodeLeaveRequestPrefillProvider;
use Modules\Ai\Contracts\AiLeaveRequestPrefillContract;

final class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $provider = config('services.ai.prefill_provider');

        if ($provider === 'local') {
            $this->app->bind(AiLeaveRequestPrefillContract::class, LocalLeaveRequestPrefillProvider::class);

            return;
        }

        if ($provider === 'opencode') {
            $this->app->bind(AiLeaveRequestPrefillContract::class, OpenCodeLeaveRequestPrefillProvider::class);

            return;
        }

        throw new InvalidArgumentException('Unsupported AI_PREFILL_PROVIDER configuration.');
    }

    public function boot(): void {}
}
