<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Modules\Leave\Models\Holiday;

final class DeleteHoliday
{
    public function __construct(
        private readonly RecordAuditLog $auditLog,
    ) {}

    public function handle(int $id, int $actorUserId): void
    {
        $holiday = Holiday::query()->findOrFail($id);
        $before = $holiday->toArray();

        $holiday->delete();

        $this->auditLog->handle(
            action: 'holiday.deleted',
            auditable: $holiday,
            before: $before,
            after: null,
            actorUserId: $actorUserId,
        );
    }
}
