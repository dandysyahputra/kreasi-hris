<?php

declare(strict_types=1);

test('notification module does not import leave or employee internals', function (): void {
    $base = base_path('modules/Notification');
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $source = file_get_contents($file->getPathname());
        expect($source)->not->toBeFalse();
        expect($source)->not->toContain("Modules\Leave\Models\\");
        expect($source)->not->toContain("Modules\Leave\Actions\\");
        expect($source)->not->toContain("Modules\Employee\Models\\");
        expect($source)->not->toContain("Modules\Employee\Actions\\");
    }
});
