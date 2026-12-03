<?php

declare(strict_types=1);

namespace Modules\Leave\Listeners;

use Modules\Identity\Events\UserChanged;
use Modules\Leave\Actions\RecordAuditLog;

final class RecordUserChange
{
    public function __construct(private readonly RecordAuditLog $auditLog) {}

    public function handle(UserChanged $event): void
    {
        $this->auditLog->handle(
            action: 'user.'.$event->action,
            auditableType: 'user',
            auditableId: $event->userId,
            before: $event->before,
            after: $event->after,
            actorUserId: $event->actorUserId,
        );
    }
}
