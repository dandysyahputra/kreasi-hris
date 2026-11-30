# Leave module

Purpose: Leave request types, balance ledger, working-day calculation, and request lifecycle.

Public API: `Contracts\LeaveRequestContract`, `Contracts\LeaveBalanceContract`, request DTOs, `Enums\RequestStatus`, and leave events.

Owns: Leave requests, leave types, balance entries, holiday calendar, and audit-log tables and models (private).

Depends on: Approval, Employee, Document, and Notification through Contracts/Events.

Key rules: Balance is a ledger; never update a balance number in place. Working-day calculation is pure and deterministic. Status transitions are centralized. Overlapping requests are rejected. Every state or configuration change writes an audit entry.

How to test: `composer test -- --filter=Leave`

Gotchas: Leave type behavior is data-driven, not hard-coded by type name. AI suggestions never change balances.
