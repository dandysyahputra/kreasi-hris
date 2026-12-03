<?php

declare(strict_types=1);

namespace Modules\Notification\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Leave\Events\LeaveRequestApproved;
use Modules\Leave\Events\LeaveRequestCancelled;
use Modules\Leave\Events\LeaveRequestRejected;
use Modules\Leave\Events\LeaveRequestSubmitted;
use Modules\Notification\Actions\LeaveNotificationRecipientResolver;
use Modules\Notification\Actions\SendLeaveBackupReminder;
use Modules\Notification\Contracts\LeaveNotificationRecipientResolverContract;
use Modules\Notification\Contracts\SendLeaveBackupReminderContract;
use Modules\Notification\Listeners\SendLeaveApprovedNotification;
use Modules\Notification\Listeners\SendLeaveCancelledNotification;
use Modules\Notification\Listeners\SendLeaveRejectedNotification;
use Modules\Notification\Listeners\SendLeaveSubmittedNotification;

final class NotificationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LeaveNotificationRecipientResolverContract::class, LeaveNotificationRecipientResolver::class);
        $this->app->bind(SendLeaveBackupReminderContract::class, SendLeaveBackupReminder::class);
    }

    public function boot(): void
    {
        Event::listen(LeaveRequestSubmitted::class, SendLeaveSubmittedNotification::class);
        Event::listen(LeaveRequestApproved::class, SendLeaveApprovedNotification::class);
        Event::listen(LeaveRequestRejected::class, SendLeaveRejectedNotification::class);
        Event::listen(LeaveRequestCancelled::class, SendLeaveCancelledNotification::class);
    }
}
