<?php

declare(strict_types=1);

namespace Modules\Notification\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Notification\DTOs\LeaveNotificationPayloadData;

final class LeaveRequestNotification extends Notification
{
    public function __construct(private readonly LeaveNotificationPayloadData $payload) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->payload->title)
            ->greeting('Halo,')
            ->line($this->payload->message)
            ->line('Jenis pengajuan: '.$this->payload->leaveTypeName)
            ->line('Tanggal: '.$this->payload->startDate.' - '.$this->payload->endDate)
            ->line('Status: '.$this->payload->statusLabel)
            ->action('Lihat Pengajuan', $this->payload->url)
            ->line('Email ini dikirim otomatis oleh HRIS Kreasi Advertising.');
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(object $notifiable): array
    {
        return $this->payload->toDatabaseArray();
    }
}
