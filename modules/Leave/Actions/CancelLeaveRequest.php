<?php

declare(strict_types=1);

namespace Modules\Leave\Actions;

use Modules\Leave\Approval\DecisionCommand;
use Modules\Leave\DTOs\CancelLeaveRequestData;
use Modules\Leave\DTOs\LeaveRequestDecisionData;
use Modules\Leave\Enums\DecisionAction;

final class CancelLeaveRequest
{
    public function __construct(
        private readonly ApplyLeaveRequestDecision $applyDecision,
    ) {}

    public function handle(CancelLeaveRequestData $data): LeaveRequestDecisionData
    {
        return $this->applyDecision->handle(new DecisionCommand(
            requestId: $data->requestId,
            actorUserId: $data->actorUserId,
            actorRole: $data->actorRole,
            decision: DecisionAction::Cancelled,
            reason: $data->reason,
            confirmationNote: $data->confirmationNote,
        ));
    }
}
