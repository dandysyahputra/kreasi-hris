<?php

declare(strict_types=1);

namespace Modules\Notification\DTOs;

final readonly class LeaveNotificationPayloadData
{
    public function __construct(
        public int $requestId,
        public string $leaveTypeName,
        public string $startDate,
        public string $endDate,
        public string $statusLabel,
        public string $url,
        public string $title,
        public string $message,
    ) {}

    /**
     * @return array<string, int|string>
     */
    public function toDatabaseArray(): array
    {
        return [
            'request_id' => $this->requestId,
            'leave_type_name' => $this->leaveTypeName,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'status' => $this->statusLabel,
            'url' => $this->url,
            'title' => $this->title,
            'message' => $this->message,
        ];
    }
}
