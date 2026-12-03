<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Illuminate\Database\Eloquent\Model;
use Modules\Leave\Models\AuditLog;

final class RecordAuditLog
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function handle(
        string $action,
        ?Model $auditable = null,
        ?array $before = null,
        ?array $after = null,
        ?int $actorUserId = null,
        ?string $reason = null,
        ?string $auditableType = null,
        ?int $auditableId = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'action' => $action,
            'auditable_type' => $auditable?->getMorphClass() ?? $auditableType,
            'auditable_id' => $auditable?->getKey() ?? $auditableId,
            'actor_user_id' => $actorUserId,
            'before' => $before,
            'after' => $after,
            'reason' => $reason,
        ]);
    }
}
