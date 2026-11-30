<?php

declare(strict_types=1);

namespace Modules\Employee\DTOs;

final readonly class EmployeeData
{
    public function __construct(
        public int $id,
        public int $userId,
        public string $name,
        public string $email,
        public string $joinDate,
        public bool $isActive,
        public ?int $approverId,
    ) {}
}
