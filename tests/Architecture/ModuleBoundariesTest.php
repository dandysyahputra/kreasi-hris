<?php

declare(strict_types=1);

namespace Tests\Architecture;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class ModuleBoundariesTest extends TestCase
{
    private const PUBLIC_SURFACES = ['Contracts', 'DTOs', 'Enums', 'Events'];

    private const FILAMENT_SURFACES = ['Contracts', 'DTOs', 'Enums', 'Events', 'Models'];

    private const ALLOWED_MODEL_RELATIONS = [
        'App\\Models\\User' => ['Modules\\Employee\\Models\\Employee'],
        'Modules\\Employee\\Models\\Employee' => ['App\\Models\\User'],
    ];

    private const DEPENDENCIES = [
        'Identity' => [],
        'Employee' => ['Identity'],
        'Leave' => ['Employee', 'Document', 'Notification', 'Identity'],
        'Notification' => ['Employee', 'Identity', 'Leave'],
        'Document' => [],
        'Ai' => ['Employee', 'Leave'],
    ];

    public function test_modules_only_reference_public_api_of_allowed_modules(): void
    {
        foreach ($this->moduleFiles() as $module => $files) {
            self::assertArrayHasKey($module, self::DEPENDENCIES, 'Unknown module: '.$module);

            foreach ($files as $file) {
                foreach ($this->moduleNames($file) as $name) {
                    $parts = explode('\\', $name);

                    if ($parts[0] !== 'Modules') {
                        continue;
                    }

                    $target = $parts[1] ?? '';

                    if ($target === '' || $target === $module) {
                        continue;
                    }

                    self::assertContains(
                        $target,
                        self::DEPENDENCIES[$module],
                        $file.' must not depend on module '.$target,
                    );
                    self::assertContains(
                        $parts[2] ?? '',
                        self::PUBLIC_SURFACES,
                        $file.' may only reference Contracts, DTOs, Enums, or Events of '.$target,
                    );
                }
            }
        }
    }

    public function test_app_files_only_reference_allowed_module_surfaces(): void
    {
        foreach ($this->appPhpFiles() as $file) {
            $class = $this->classFromFile($file);

            if ($class === null) {
                continue;
            }

            $modelAware = str_starts_with($class, 'App\\Filament')
                || str_starts_with($class, 'App\\Policies')
                || str_starts_with($class, 'App\\Providers');
            $surfaces = $modelAware ? self::FILAMENT_SURFACES : self::PUBLIC_SURFACES;

            foreach ($this->moduleNames($file) as $name) {
                $parts = explode('\\', $name);

                if ($parts[0] !== 'Modules') {
                    continue;
                }

                if ($class === 'App\\Models\\User' && $name === 'Modules\\Employee\\Models\\Employee') {
                    continue;
                }

                self::assertContains(
                    $parts[2] ?? '',
                    $surfaces,
                    $file.' may only reference '.implode(', ', $surfaces).' of '.$name,
                );
            }
        }
    }

    public function test_cross_module_eloquent_relations_are_explicitly_allowed(): void
    {
        foreach (array_merge(array_values($this->moduleFiles()), [$this->appPhpFiles()]) as $files) {
            foreach ($files as $file) {
                $source = file_get_contents($file);

                if ($source === false) {
                    throw new RuntimeException('Cannot read '.$file);
                }

                if (! preg_match('/\b(?:belongsTo|hasOne|hasMany|belongsToMany|morphOne|morphMany|morphToMany|morphedByMany)\s*\(/', $source)) {
                    continue;
                }

                $class = $this->classFromFile($file);

                if ($class === null) {
                    continue;
                }

                $names = $this->moduleNames($file);

                if (in_array('App\\Models\\User', $names, true)) {
                    $names[] = 'App\\Models\\User';
                }

                foreach ($names as $target) {
                    if ($target === $class) {
                        continue;
                    }

                    $parts = explode('\\', $target);
                    $isModel = $target === 'App\\Models\\User'
                        || ($parts[0] === 'Modules' && ($parts[2] ?? '') === 'Models' && isset($parts[3]));

                    if (! $isModel) {
                        continue;
                    }

                    self::assertContains(
                        $target,
                        self::ALLOWED_MODEL_RELATIONS[$class] ?? [],
                        $file.' has an undeclared Eloquent relation to '.$target,
                    );
                }
            }
        }
    }

    private function appPhpFiles(): array
    {
        $files = [];
        $base = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'app';

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    private function classFromFile(string $file): ?string
    {
        $source = file_get_contents($file);

        if ($source === false) {
            throw new RuntimeException('Cannot read '.$file);
        }

        if (! preg_match('/namespace\s+([^;]+);/', $source, $namespaceMatch)
            || ! preg_match('/\b(?:final\s+|abstract\s+|readonly\s+)*(?:class|interface|enum|trait)\s+(\w+)/', $source, $classMatch)) {
            return null;
        }

        return trim($namespaceMatch[1]).'\\'.$classMatch[1];
    }

    private function moduleFiles(): array
    {
        $files = [];
        $base = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'modules';

        foreach (glob($base.DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR) ?: [] as $moduleDir) {
            $module = basename($moduleDir);
            $files[$module] = [];

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($moduleDir, FilesystemIterator::SKIP_DOTS),
            );

            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $files[$module][] = $file->getPathname();
                }
            }
        }

        return $files;
    }

    private function moduleNames(string $file): array
    {
        $source = file_get_contents($file);

        if ($source === false) {
            throw new RuntimeException('Cannot read '.$file);
        }

        $names = [];
        $buffer = '';

        foreach (token_get_all($source) as $token) {
            if (is_array($token)) {
                if (in_array($token[0], [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                    if ($buffer !== '') {
                        $names[] = $buffer;
                        $buffer = '';
                    }

                    $names[] = ltrim($token[1], '\\');

                    continue;
                }

                if ($token[0] === T_STRING || $token[0] === T_NS_SEPARATOR) {
                    $buffer .= $token[1];

                    continue;
                }
            }

            if ($buffer !== '') {
                $names[] = $buffer;
                $buffer = '';
            }
        }

        if ($buffer !== '') {
            $names[] = $buffer;
        }

        return array_values(array_unique($names));
    }
}
