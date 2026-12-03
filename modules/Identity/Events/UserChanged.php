<?php

declare(strict_types=1);

namespace Modules\Identity\Events;

/**
 * @param  array<string, mixed>|null  $before
 * @param  array<string, mixed>|null  $after
 */
final readonly class UserChanged
{
    public function __construct(
        public int $userId,
        public string $action,
        public ?array $before,
        public ?array $after,
        public ?int $actorUserId,
    ) {}
}
