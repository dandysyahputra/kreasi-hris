<?php

declare(strict_types=1);

namespace Modules\Leave\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Modules\Leave\DTOs\LeaveRequestEventData;

final readonly class LeaveBackupChanged implements ShouldDispatchAfterCommit
{
    public function __construct(
        public LeaveRequestEventData $data,
        public ?int $oldBackupEmployeeId,
        public ?int $newBackupEmployeeId,
        public bool $newBackupIsApprover,
    ) {}
}
