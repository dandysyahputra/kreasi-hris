<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

final class DeployCheckCommand extends Command
{
    protected $signature = 'app:deploy-check';

    protected $description = 'Validate deployment readiness for shared hosting';

    public function handle(): int
    {
        $failures = [];

        if (version_compare(PHP_VERSION, '8.3.0', '<')) {
            $failures[] = sprintf('PHP %s is installed, but PHP 8.3+ is required.', PHP_VERSION);
        }

        // ctype and mbstring may be provided by symfony polyfills, so they are excluded below.
        $requiredExts = ['dom', 'fileinfo', 'filter', 'hash', 'intl', 'json', 'libxml', 'openssl', 'pcre', 'phar', 'reflection', 'session', 'simplexml', 'tokenizer', 'xml', 'xmlreader', 'xmlwriter', 'zip', 'pdo_mysql'];
        $missingExts = [];
        foreach ($requiredExts as $ext) {
            if (! extension_loaded($ext)) {
                $missingExts[] = $ext;
            }
        }
        if (! empty($missingExts)) {
            $failures[] = sprintf('Missing PHP extensions: %s', implode(', ', $missingExts));
        }

        $dirs = [
            storage_path('framework/cache'),
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('logs'),
            storage_path('app/private'),
            base_path('bootstrap/cache'),
        ];
        $notWritable = [];
        foreach ($dirs as $dir) {
            if (! is_dir($dir) || ! is_writable($dir)) {
                $notWritable[] = $dir;
            }
        }
        if (! empty($notWritable)) {
            $failures[] = sprintf('Not writable: %s', implode(', ', $notWritable));
        }

        if (Config::get('app.env') === 'production') {
            if ((bool) Config::get('app.debug') === true) {
                $failures[] = 'APP_DEBUG must be false in production.';
            }
            if (! Config::get('app.url')) {
                $failures[] = 'APP_URL is not set.';
            }
            if (Config::get('queue.default') !== 'database') {
                $failures[] = 'QUEUE_CONNECTION must be database in production.';
            }
            if (Config::get('mail.mailer') === 'log') {
                $failures[] = 'MAIL_MAILER must not be log in production; configure SMTP.';
            }
            if (Config::get('session.driver') !== 'database') {
                $failures[] = 'SESSION_DRIVER must be database in production.';
            }
            if (Config::get('cache.default') !== 'database') {
                $failures[] = 'CACHE_STORE must be database in production.';
            }
        }

        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $failures[] = 'Database connection failed: '.$e->getMessage();
        }

        foreach (['css/filament', 'js/filament'] as $assetDir) {
            $path = public_path($assetDir);
            if (! is_dir($path)) {
                $failures[] = 'Filament assets not found at '.$path;
            }
        }

        if (! empty($failures)) {
            $this->error('Deployment check FAILED');
            foreach ($failures as $i => $failure) {
                $this->line(sprintf('[%d] %s', $i + 1, $failure));
            }

            return self::FAILURE;
        }

        $this->info('Deployment check PASSED');
        $this->line(' - PHP version: '.PHP_VERSION);
        $this->line(' - Required extensions: OK');
        $this->line(' - Storage permissions: OK');
        $this->line(' - Database connectivity: OK');
        $this->line(' - Filament assets: OK');

        return self::SUCCESS;
    }
}
