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

    private const DEPENDENCIES = [
        'Identity' => [],
        'Employee' => ['Identity'],
        'Leave' => ['Approval', 'Employee', 'Document', 'Notification'],
        'Approval' => ['Employee'],
        'Notification' => [],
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
