<?php

declare(strict_types=1);

namespace Modules\Identity\DTOs;

final readonly class UserRecipientData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
    ) {}
}
