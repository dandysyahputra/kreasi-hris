# Identity module

Purpose: Authentication, users, roles, and the canonical identity record used by other modules.

Public API: `Contracts\IdentityContract`, identity DTOs, and identity events.

Owns: Users, credentials, and role assignment tables and models (private).

Depends on: None.

Key rules: Expose identity data only through Contracts. Never expose credentials or raw personal data to other modules.

How to test: `composer test -- --filter=Identity`

Gotchas: Do not let Employee copy identity fields that should be fetched through IdentityContract.
