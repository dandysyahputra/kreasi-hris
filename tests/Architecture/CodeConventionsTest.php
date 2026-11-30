<?php

declare(strict_types=1);

namespace Tests\Architecture;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class CodeConventionsTest extends TestCase
{
    public function test_module_php_files_declare_strict_types(): void
    {
        foreach ($this->modulePhpFiles() as $file) {
            $source = file_get_contents($file);

            self::assertNotFalse($source, 'Cannot read '.$file);
            self::assertMatchesRegularExpression(
                '/declare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;/',
                $source,
                $file.' must declare strict types',
            );
        }
    }

    public function test_action_classes_are_final(): void
    {
        $base = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'modules';

        self::assertDirectoryExists($base);

        foreach (glob($base.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'Actions'.DIRECTORY_SEPARATOR.'*.php') ?: [] as $file) {
            $source = file_get_contents($file);

            self::assertNotFalse($source, 'Cannot read '.$file);
            self::assertMatchesRegularExpression('/\bfinal\s+class\s+/', $source, $file.' must be final');
        }
    }

    private function modulePhpFiles(): array
    {
        $files = [];
        $base = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'modules';

        foreach (glob($base.DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR) ?: [] as $moduleDir) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($moduleDir, FilesystemIterator::SKIP_DOTS),
            );

            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $files[] = $file->getPathname();
                }
            }
        }

        return $files;
    }
}
