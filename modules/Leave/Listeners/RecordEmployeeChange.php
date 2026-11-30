<?php

declare(strict_types=1);

namespace Modules\Leave\Listeners;

use Modules\Employee\Events\EmployeeChanged;
use Modules\Leave\Actions\RecordAuditLog;

final class RecordEmployeeChange
{
    public function __construct(private readonly RecordAuditLog $auditLog) {}

    public function handle(EmployeeChanged $event): void
    {
        $this->auditLog->handle(
            action: 'employee.'.$event->action,
            before: $event->before,
            after: $event->after,
            actorUserId: $event->actorUserId,
        );
    }
}
