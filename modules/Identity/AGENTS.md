# Identity module

Purpose: Canonical role definition and identity-related rules used by the app shell and other modules.

Public API (implemented): `Enums\UserRole` (`super_admin`, `admin`, `employee`). Planned, not implemented: `Contracts\IdentityContract`, identity DTOs, and identity events.

Owns: Role enum and identity-related seeders. The auth user record currently lives in `App\Models\User`.

Depends on: None.

Key rules: Roles are only `super_admin`, `admin`, and `employee`. Do not add `spatie/laravel-permission` or an HR role. "Atasan" is derived from `employees.approver_id`, not a role.

How to test: `composer test -- --filter=Identity`

Gotchas: The only allowed relation across this boundary is `App\Models\User` ↔ `Modules\Employee\Models\Employee`.
