# Notification module

Purpose: Delivery of domain notifications through queued, swappable channels.

Public API: `Contracts\Notifier`, `DTOs\NotificationMessage`, and notification events.

Owns: Notification templates, delivery log, and preference tables and models (private).

Depends on: None.

Key rules: Notifications react to domain events and do not make business decisions. Never include sensitive attachment contents.

How to test: `composer test -- --filter=Notification`

Gotchas: Keep delivery queued; a failed channel must not roll back a business transaction.
