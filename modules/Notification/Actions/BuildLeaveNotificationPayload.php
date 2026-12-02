<?php

declare(strict_types=1);

namespace Modules\Notification\Actions;

use Modules\Leave\Contracts\LeaveRequestContract;
use Modules\Leave\Contracts\LeaveTypeContract;
use Modules\Leave\DTOs\LeaveRequestEventData;
use Modules\Notification\DTOs\LeaveNotificationPayloadData;

final class BuildLeaveNotificationPayload
{
    public function __construct(
        private readonly LeaveRequestContract $requests,
        private readonly LeaveTypeContract $leaveTypes,
    ) {}

    public function handle(LeaveRequestEventData $event, string $title, string $messagePrefix): ?LeaveNotificationPayloadData
    {
        $request = $this->requests->find($event->requestId);
        if ($request === null) {
            return null;
        }

        $leaveType = $this->leaveTypes->findById($event->leaveTypeId);
        $leaveTypeName = $leaveType !== null ? $leaveType->name : 'Pengajuan Cuti';
        $startDate = $request->startDate->setTimezone((string) config('app.display_timezone'))->format('d/m/Y');
        $endDate = $request->endDate->setTimezone((string) config('app.display_timezone'))->format('d/m/Y');
        $statusLabel = $request->status->getLabel();
        $url = route('leave-requests.show', ['leaveRequest' => $request->id]);

        $message = sprintf(
            '%s %s untuk tanggal %s sampai %s. Status: %s.',
            $messagePrefix,
            $leaveTypeName,
            $startDate,
            $endDate,
            $statusLabel,
        );

        return new LeaveNotificationPayloadData(
            requestId: $request->id,
            leaveTypeName: $leaveTypeName,
            startDate: $startDate,
            endDate: $endDate,
            statusLabel: $statusLabel,
            url: $url,
            title: $title,
            message: $message,
        );
    }
}
