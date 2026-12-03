# Notification module

Purpose: In-app and email notifications triggered by domain events.

Public API (implemented): `Contracts\LeaveNotificationRecipientResolverContract`, `Contracts\SendLeaveBackupReminderContract`, `DTOs\LeaveNotificationRecipientData`, `DTOs\LeaveNotificationPayloadData`. Notifications and listeners are internal.

Owns: Notification handling code and listeners for Leave events. Only Laravel's built-in `notifications` table is used; there are no delivery-log or preference tables.

Depends on: `Modules\Leave` (public events/contracts/DTOs/enums), `Modules\Employee\Contracts\EmployeeContract`, `Modules\Identity\Contracts\UserRecipientContract`, `Modules\Identity\Contracts\UserNotifierContract`, and `Enums\UserRole`.

Key rules: Notifications react to domain events and do not make business decisions. Keep queues on the `database` driver; listeners are queued with `afterCommit` semantics. A failed notification channel must not roll back a business transaction. Never include reason text, health details, or attachment contents/URLs in emails or notification payloads.

How to test: `composer test -- --filter=Notification`

Gotchas: No delivery-log or preference tables. No websocket or push transport in v1. Shared hosting uses cron `php artisan schedule:run` every minute; scheduler runs `queue:work --stop-when-empty --max-time=50 --tries=3` with `withoutOverlapping()`.
