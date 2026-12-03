<?php

declare(strict_types=1);

namespace Modules\Leave\Contracts;

use Illuminate\Database\Eloquent\Model;

interface RecordAuditLogContract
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
    ): void;
}
