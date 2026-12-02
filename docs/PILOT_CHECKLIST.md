# Pilot Checklist — Deployment Smoke Test

Purpose: verify the shared‑hosting deployment end‑to‑end before go‑live.
Perform each check in the order listed; record Pass/Fail and any notes.

## Section 1 — Role‑based login

| # | Check | Expected result | Status | Notes |
|---|---|---|---|---|
| 1.1 | Log in as **employee** (`employee` role) | Redirected to `/pengajuan` (leave request form) | | |
| 1.2 | Log in as **admin** (`admin` role) | Redirected to `/admin` (Filament panel) | | |
| 1.3 | Log in as **super admin** (`super_admin` role) | Redirected to `/admin` (Filament panel) | | |
| 1.4 | Access `/admin` without logging in | Redirected to `/login` | | |

## Section 2 — Leave request lifecycle

| # | Check | Expected result | Status | Notes |
|---|---|---|---|---|
| 2.1 | Employee submits a leave request via `/pengajuan` | Request created with status `submitted`; appears in employee's list | | |
| 2.2 | Employee views own request detail | Request data correct; no 404/500 | | |
| 2.3 | Super admin / admin approves request in `/persetujuan` | Status changes to `approved`; audit log entry written | | |
| 2.4 | Employee views approved request | Status shows `approved` | | |
| 2.5 | Rejection requires a reason | Rejected request with reason stored; audit log entry written | | |

## Section 3 — Notification email & bell

| # | Check | Expected result | Status | Notes |
|---|---|---|---|---|
| 3.1 | Notification email arrives on request submit / approve | Email received in mailbox (SMTP configured, not `log`) | | |
| 3.2 | In‑app notification bell (`/pengajuan/saya` or dashboard) | New notification appears after approve/reject | | |
| 3.3 | Polling works without websockets | Bell updates on page refresh / poll | | |

## Section 4 — Document download access control

| # | Check | Expected result | Status | Notes |
|---|---|---|---|---|
| 4.1 | Authorised user downloads own document | File downloads with correct content type | | |
| 4.2 | Unauthorised user downloads another's document | `403 Forbidden` | | |
| 4.3 | Direct URL to private attachment (`https://hris.example.com/storage/...`) | `404` or `403` — attachment NOT reachable | | |
| 4.4 | Audit log records document access | `recordDocumentAccess` entry present | | |

## Section 5 — Holiday calendar

| # | Check | Expected result | Status | Notes |
|---|---|---|---|---|
| 5.1 | Leave day calculation excludes weekends + holidays | `CalculateLeaveDays` returns correct working days | | |
| 5.2 | Admin can add/edit/delete holidays in Filament panel | Changes reflected in day calculation | | |
| 5.3 | Government collective leave (`cuti bersama`) can be entered | Holiday appears in calendar | | |

## Section 6 — Cron / queue without the terminal

| # | Check | Expected result | Status | Notes |
|---|---|---|---|---|
| 6.1 | `* * * * * php /path/to/artisan schedule:run` | Runs every minute; no errors in `storage/logs/laravel.log` | | |
| 6.2 | Queue processes | `queue:work --stop-when-empty --max-time=50` sends pending jobs | | |
| 6.3 | Verify cron is registered | `crontab -l` or host cron UI shows the entry | | |

## Section 7 — Password reset

| # | Check | Expected result | Status | Notes |
|---|---|---|---|---|
| 7.1 | Request password reset on `/forgot-password` | Reset email arrives with valid token | | |
| 7.2 | Complete reset via `/reset-password/{token}` | Password changed; login works with new password | | |

## Section 8 — Mobile viewport

| # | Check | Expected result | Status | Notes |
|---|---|---|---|---|
| 8.1 | Open login page on mobile / device emulator | Layout usable, no horizontal overflow | | |
| 8.2 | Open `/pengajuan` form on mobile | Form inputs and submit button accessible | | |
| 8.3 | Open `/persetujuan` on mobile | Approval buttons tappable | | |

---

## Section 9 — Go / No‑Go Gates

| Gate | Requirement | Pass condition | Status |
|---|---|---|---|
| 9.1 | **composer check green** | `composer check` (lint + analyse + test) passes locally | |
| 9.2 | **Acceptance matrix** | No missing P0 row (login, submit, approve, notification email, bell, document access control, holiday calendar, cron/queue, password reset, mobile viewport) | |
| 9.3 | **Backup restore drill** | Restore drill executed **once** successfully (database + private storage) | |
| 9.4 | **Demo seeder disabled** | Production `db:seed` skips demo super‑admin (verified in `tests/Feature/Identity/SuperAdminProvisioningTest`) | |

> **Decision rule**: If any Go/No‑Go gate fails, **do not deploy**. Fix and re‑test until all gates pass.

---

## Section 10 — First super admin (production only)

1. Run `php artisan app:create-super-admin`.
2. Enter **name**, **email**.
3. Enter **password** twice — must be ≥ 12 characters with at least one uppercase, one lowercase, one digit, one symbol. Weak passwords are rejected.
4. Verify the user appears with `role = super_admin`.
5. **No hard‑coded credentials** are used anywhere.

---

## Section 11 — Rollback plan

If any critical section (2–6) fails:

1. Revert code to previous deployment commit.
2. Restore database backup taken before migration.
3. Re‑run `php artisan migrate --force` if needed (idempotent).
4. Re‑upload `.htaccess` and `index.php` if overwritten.
5. Re‑test all Go/No‑Go gates.