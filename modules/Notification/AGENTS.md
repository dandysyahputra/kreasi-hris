# Notification module

Purpose: In-app and email notifications triggered by domain events.

Public API: `Contracts\Notifier`, `DTOs\NotificationMessage`, and notification events are planned, not implemented yet.

Owns: Notification handling code. Only Laravel's built-in `notifications` table is used; there are no delivery-log or preference tables.

Depends on: None. Domain modules trigger notifications through events.

Key rules: Notifications react to domain events and do not make business decisions. Keep queues on the `database` driver; a failed channel must not roll back a business transaction. Never include sensitive attachment contents.

How to test: `composer test -- --filter=Notification`

Gotchas: No delivery-log or preference tables. No websocket or push transport in v1.
