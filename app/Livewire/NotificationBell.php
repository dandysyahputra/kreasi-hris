<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

final class NotificationBell extends Component
{
    #[Computed]
    public function unreadCount(): int
    {
        $user = $this->user();

        return $user === null ? 0 : $user->unreadNotifications()->count();
    }

    /**
     * @return list<DatabaseNotification>
     */
    #[Computed]
    public function notifications(): array
    {
        $user = $this->user();

        if ($user === null) {
            return [];
        }

        /** @var list<DatabaseNotification> $notifications */
        $notifications = $user->notifications()
            ->latest()
            ->limit(8)
            ->get()
            ->all();

        return $notifications;
    }

    public function markAsRead(string $notificationId): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $notification = $user->notifications()->whereKey($notificationId)->first();
        $notification?->markAsRead();
    }

    public function markAllAsRead(): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $user->unreadNotifications->markAsRead();
    }

    public function render(): View
    {
        return view('livewire.notification-bell');
    }

    private function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}
