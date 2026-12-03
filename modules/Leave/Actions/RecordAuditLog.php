<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Illuminate\Database\Eloquent\Model;
use Modules\Leave\Contracts\RecordAuditLogContract;
use Modules\Leave\Models\AuditLog;

final class RecordAuditLog implements RecordAuditLogContract
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(
        string $action,
        ?Model $auditable = null,
        ?array $before = null,
        ?array $after = null,
        ?int $actorUserId = null,
        ?string $reason = null,
        ?string $auditableType = null,
        ?int $auditableId = null,
    ): void {
        $this->handle(
            action: $action,
            auditable: $auditable,
            before: $before,
            after: $after,
            actorUserId: $actorUserId,
            reason: $reason,
            auditableType: $auditableType,
            auditableId: $auditableId,
        );
    }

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
