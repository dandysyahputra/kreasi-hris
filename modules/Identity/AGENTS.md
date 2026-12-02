# Identity module

Purpose: Canonical role definition and identity-related rules used by the app shell and other modules.

Public API (implemented): `Enums\UserRole` (`super_admin`, `admin`, `employee`), `Contracts\UserRecipientContract` and `DTOs\UserRecipientData` for role-based and ID-based user recipient lookup, `Contracts\UserNotifierContract` for sending framework notifications to user IDs. Planned, not implemented: other identity DTOs and identity events.

Owns: Role enum and identity-related seeders. The auth user record currently lives in `App\Models\User`.

Depends on: None.

Key rules: Roles are only `super_admin`, `admin`, and `employee`. Do not add `spatie/laravel-permission` or an HR role. "Atasan" is derived from `employees.approver_id`, not a role.

How to test: `composer test -- --filter=Identity`

Gotchas: The only allowed relation across this boundary is `App\Models\User` ↔ `Modules\Employee\Models\Employee`.
