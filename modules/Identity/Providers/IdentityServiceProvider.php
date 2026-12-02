<?php

declare(strict_types=1);

namespace Modules\Identity\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Identity\Actions\UserNotifier;
use Modules\Identity\Actions\UserRecipientRepository;
use Modules\Identity\Contracts\UserNotifierContract;
use Modules\Identity\Contracts\UserRecipientContract;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserRecipientContract::class, UserRecipientRepository::class);
        $this->app->bind(UserNotifierContract::class, UserNotifier::class);
    }

    public function boot(): void {}
}
