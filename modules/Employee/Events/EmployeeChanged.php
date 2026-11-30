<?php

declare(strict_types=1);

namespace Modules\Employee\Events;

final readonly class EmployeeChanged
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function __construct(
        public int $employeeId,
        public string $action,
        public ?array $before,
        public ?array $after,
        public ?int $actorUserId,
    ) {}
}
