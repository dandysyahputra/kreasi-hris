<?php

declare(strict_types=1);

namespace Modules\Leave\Approval;

use Modules\Leave\Enums\RequestStatus;

final class RequestStatusMachine
{
    /**
     * @var array<string, list<RequestStatus>>
     */
    private const TRANSITIONS = [
        RequestStatus::Draft->value => [RequestStatus::Submitted, RequestStatus::Cancelled],
        RequestStatus::Submitted->value => [RequestStatus::Approved, RequestStatus::Rejected, RequestStatus::Cancelled],
        RequestStatus::Approved->value => [RequestStatus::Cancelled],
        RequestStatus::Rejected->value => [],
        RequestStatus::Cancelled->value => [],
    ];

    public function initialStatus(): RequestStatus
    {
        return RequestStatus::Submitted;
    }

    public function canTransition(RequestStatus $from, RequestStatus $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from->value], true);
    }
}
