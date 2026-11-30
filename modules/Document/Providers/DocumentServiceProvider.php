<?php

declare(strict_types=1);

namespace Modules\Document\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Document\Actions\PrivateDocumentStore;
use Modules\Document\Contracts\DocumentStore;

final class DocumentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DocumentStore::class, PrivateDocumentStore::class);
    }

    public function boot(): void {}
}
