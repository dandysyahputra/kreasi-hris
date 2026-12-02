<?php

declare(strict_types=1);

namespace Modules\Notification\Contracts;

use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Notification\DTOs\LeaveNotificationRecipientData;

interface LeaveNotificationRecipientResolverContract
{
    /**
     * @return list<LeaveNotificationRecipientData>
     */
    public function recipientsForSubmitted(LeaveRequestEventData $event): array;

    /**
     * @return list<LeaveNotificationRecipientData>
     */
    public function recipientsForDecision(LeaveRequestEventData $event): array;

    /**
     * @return list<LeaveNotificationRecipientData>
     */
    public function recipientsForCancelled(LeaveRequestEventData $event): array;
}
