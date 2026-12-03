<?php

declare(strict_types=1);

namespace Modules\Leave\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Modules\Leave\DTOs\LeaveRequestEventData;

final readonly class LeaveBackupDesignated implements ShouldDispatchAfterCommit
{
    public function __construct(
        public LeaveRequestEventData $data,
        public ?int $backupEmployeeId,
        public bool $backupIsApprover,
        public ?string $handoverNote,
    ) {}
}
