# Employee module

Purpose: Employee profile and employment data required by leave and approval workflows.

Public API: `Contracts\EmployeeContract`, `DTOs\EmployeeData`, and employee events.

Owns: Employee, position, and employment-history tables and models (private).

Depends on: Identity via `Contracts\IdentityContract`.

Key rules: Other modules receive employee data only through EmployeeContract and DTOs. No cross-module Eloquent relationships.

How to test: `composer test -- --filter=Employee`

Gotchas: Health-related employee data belongs in Document/Leave, not here, unless explicitly approved by the owner.
