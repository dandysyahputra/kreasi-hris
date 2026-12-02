<?php

declare(strict_types=1);

namespace Modules\Notification\DTOs;

final readonly class LeaveNotificationRecipientData
{
    public function __construct(
        public int $userId,
        public string $email,
        public string $name,
    ) {}
}
