# Approval module

Purpose: Generic approval workflow for any approvable subject.

Public API: `Contracts\Approvable`, `Contracts\ApprovalService`, approval DTOs, `Enums\ApprovalStatus`, and approval events.

Owns: Approval flows, steps, decisions, and delegate tables and models (private).

Depends on: Employee via `Contracts\EmployeeContract` to resolve approvers.

Key rules: Approval is unaware of Leave specifics. Decisions are immutable history; changes create new records. Missing or unavailable approvers escalate through configured fallback, never auto-approve.

How to test: `composer test -- --filter=Approval`

Gotchas: Do not import Leave enums, models, or actions here. Use an abstract approvable subject.
