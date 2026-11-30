# Employee module

Purpose: Employee profile and employment data required by leave requests and approval routing.

Public API (implemented): `Contracts\EmployeeContract` and `DTOs\EmployeeData`. Planned, not implemented: employee events.

Owns: Employee table and model (private). Position and employment-history tables are not implemented yet.

Depends on: Nothing through module Contracts. The app shell may resolve employees through `EmployeeContract`.

Key rules: Other modules receive employee data only through `EmployeeContract` and DTOs. Store `approver_id` for one-step approval; if it is missing or resolves to the requester, the request goes to super admin.

How to test: `composer test -- --filter=Employee`

Gotchas: No cross-module Eloquent relations except `App\Models\User` ↔ `Modules\Employee\Models\Employee` (`user()` / `employee()`).
