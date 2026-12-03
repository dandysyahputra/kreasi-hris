# Leave module

Purpose: Leave request types, balance ledger, working-day calculation, calendar, and request lifecycle.

Public API (implemented): `Contracts\LeaveRequestContract`, `Contracts\LeaveBalanceContract`, `Contracts\LeaveTypeContract`, `Contracts\HolidayCalendarContract`, `Contracts\LeaveDayCalculatorContract`, `Contracts\AnnualEntitlementContract`, `Contracts\RecordAuditLogContract`, request/balance/type/decision DTOs, `DTOs\BackupAssignmentData`, `DTOs\ChangeBackupData`, `DTOs\RespondToBackupRequestData`, `DTOs\AnnualEntitlementPreviewData`, `DTOs\AnnualEntitlementRunData`, DTOs for calculated days and status counts, public enums (`BackupStatus`, `DecisionAction`, `RequestStatus`, etc.), and public events (`LeaveBackupChanged`, `LeaveBackupDesignated`, `LeaveBackupResponded`, `LeaveBackupUnavailable`, `LeaveRequestSubmitted`, `LeaveRequestApproved`, `LeaveRequestRejected`, `LeaveRequestCancelled`). Approval lifecycle under `Approval/`, `Policies/LeaveRequestPolicy`, and internal Actions are private.

Owns: Leave requests, leave types, balance entries, holidays, audit-log tables and models, and approval records (all private except the public API above).

Depends on: Employee, Document, and Notification through Contracts/Events; Identity through `Enums\UserRole` for actor authorization and `Contracts\UserRecipientContract` for decision attribution.

Key rules: Working days are Monday–Saturday minus holidays; Sunday is non-working. Balance is a ledger with an expiry entry before each new grant; no in-place balance updates. Requests are created as `submitted` (no user-facing draft). Backup eligibility and response use `LeaveRequestContract` and `EmployeeContract`; do not call internal Actions from the app shell. Approval is one step with immutable decisions, mandatory approval notes of at least five characters, mandatory admin-on-behalf notes, no self-approval, and super admin fallback only. Overlapping requests are rejected. Annual entitlement previews are read-only and manual runs use the same idempotent grant action as the Artisan command. Holiday API sync is manual only and never overwrites manual rows. Store UTC; display from `config('app.display_timezone')`.

How to test: `composer test -- --filter=Leave`

Gotchas: Leave type behavior is data-driven, not hard-coded by type name. Default entitlements (3 months → 6 days, 12 months → 12 days, no carry-over) are `[ASSUMPTION]` pending owner sign-off. AI suggestions never change balances.
