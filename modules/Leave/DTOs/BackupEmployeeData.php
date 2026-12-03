<?php

declare(strict_types=1);

namespace Modules\Leave\DTOs;

final readonly class BackupEmployeeData
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}
}
