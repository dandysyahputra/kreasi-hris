# EMPLOYEE_PORTAL_PROMPTS.md — Prompt membangun portal karyawan (Livewire)

Portal karyawan di `/login` belum ada, sedangkan panel Filament di `/admin` sudah. Prompt di bawah membangun sisi karyawan dengan **memakai logika yang sudah ada** (Actions/Contracts), bukan menulis ulang.

## Cara pakai

1. Tempel **PREAMBLE** dari `FIX_PROMPTS.md` di awal setiap sesi, lalu **PORTAL DECISIONS** di bawah, lalu prompt fasenya.
2. **Satu prompt = satu sesi opencode baru.** Mulai dengan mode Plan, setujui rencana, lalu Build. Commit setelah tiap fase.
3. Urutan wajib: **P0 → P1 → P2 → P3 → P4 → P5 → P6.** P0 hanya inventaris (tanpa kode) dan menentukan sisa pekerjaan.
4. Bila P0 menemukan fitur yang logikanya hanya ada di dalam halaman Filament, fitur itu diekstrak dulu ke Action + Contract sebelum dibuat UI karyawannya.

---

## PORTAL DECISIONS (tempel setelah PREAMBLE)

```text
PORTAL DECISIONS
P1  Routes and auth. /login is the employee portal login; /admin is the Filament panel.
    One session and one guard for both. After login at /login: employee -> /beranda;
    admin and super_admin -> /admin. Role `employee` that opens /admin is redirected to
    /login with a friendly message and never sees a bare 403. Password reset works for
    ALL roles from the portal (forgot-password routes are public, throttled, and do not
    reveal whether an email exists).
P2  Admin and super_admin are also employees (they have their own leave and attendance).
    They may use the portal for their own requests. The portal shows an "Panel Admin"
    link for those roles; the admin panel shows a "Portal Karyawan" link.
P3  Portal path structure (mobile-first):
    /beranda, /pengajuan, /pengajuan/baru, /pengajuan/{id}, /persetujuan (approvers
    only), /kalender, /absensi (only if attendance exists), /notifikasi, /akun.
    Keep existing /pengajuan routes if they already exist; do not break them.
P4  UI stack: Livewire + Blade + the project's existing Tailwind/Vite setup. No new
    UI packages without asking me. Language: Indonesian. Design for a 360px-wide phone
    first, then tablet/desktop. Bottom navigation on mobile (Beranda, Pengajuan,
    Persetujuan [only for approvers, with a pending-count badge], Absen [if it exists],
    Akun) and a top bar with the notification bell.
P5  Business logic only through module Contracts (D1b). Livewire components collect
    input, call Contracts, and render results or errors. If a capability needed by the
    portal exists only inside a Filament page or action, first extract it to an Action
    exposed through a Contract, make the Filament code call it, then use it from the
    portal. Never duplicate rules in the UI.
P6  Privacy. Only the request owner, the owner's approver (or active delegate), admin
    and super_admin may see a request's reason and attachments (use the existing
    policies). The team calendar shows only leave type and dates, never reasons, health
    details or attachments. Notifications and emails contain no reasons.
P7  Errors and states. Domain exceptions map to friendly Indonesian messages; never show
    stack traces or raw exception text. Every list has an empty state, every action has a
    loading state, destructive actions ask for confirmation.
P8  PWA. Cache static assets only. Never cache authenticated HTML or JSON responses.
    Logout clears caches. Offline page is generic and contains no personal data.
```

---

## P0 — Inventaris (tanpa kode)

```text
PHASE P0: inventory only. Do NOT write or change any code. Output docs/PORTAL_INVENTORY.md
and a short chat summary.

1. Routes and auth: run `php artisan route:list`. Describe the current /login and /admin
   behavior, guards, middleware, redirects, and whether employees can currently log in,
   reset a password, and reach any /pengajuan page. Describe how User.role and the
   Filament canAccessPanel() rule work today.

2. Capability map. For each portal capability below, state: does domain logic exist
   (Action/Contract/DTO with file refs)? Is it already exposed through a Contract?
   Is it only inside a Filament page/action? Are there tests? Capabilities:
   a. Submit request (+ dry-run/preview), list own requests, request detail with
      decision history, cancel, attachment upload and authorized download
   b. Balances: annual leave balance, izin datang terlambat quota this month,
      balance-expiry warning data
   c. Approver inbox: pending requests of direct reports, approve, reject (reason),
      approver delegation (set/revoke delegate, date range, loop/self checks)
   d. Team calendar data (who is on leave/izin, type + dates only)
   e. Daily attendance: what exists (check in/out, today status, history, corrections,
      location or not, who may edit)
   f. Notifications: list, unread count, mark read, polling
   g. Account: profile read-only fields, change password, logout, forgot/reset password
   h. Dashboard ("Beranda") data: latest requests, pending counts, today's status
   i. PWA assets: manifest, service worker, icons, offline page (what exists today)
   j. First-login flow: is there a forced password change for admin-created accounts?

3. Gaps and risks: list capabilities whose logic is only in Filament code (these need
   extraction first), any missing authorization checks you notice, and any existing
   Livewire components/views that should be reused or replaced.

4. Proposed task list for phases P1-P6 adjusted to what you found, with estimated size
   (S/M/L) per task. Mark anything that would need a decision from me (for example a
   forced password change, attendance location rules) as a QUESTION; do not decide it.
```

---

## P1 — Kerangka portal, login, dan akun

```text
PHASE P1: portal shell, authentication, and account pages.

1. Layout: a mobile-first Livewire/Blade layout with top bar (app name, notification bell
   placeholder, user menu) and bottom navigation per P4. Menu items appear only when the
   user is allowed to use them (Persetujuan only for approvers). Show the "Panel Admin"
   link for admin/super_admin (P2). Add a "Portal Karyawan" link to the Filament panel
   user menu or navigation for the same roles.

2. Authentication (P1):
   - /login page (Indonesian): email + password, "ingat saya" optional, throttled
     attempts with a friendly lockout message, redirect by role after login, intended-URL
     support. Inactive employees (is_active = false) cannot log in and get a neutral message.
   - Logout (POST) that also invalidates the session.
   - /lupa-password and /reset-password/{token}: reuse Laravel's password broker; response
     is identical whether or not the email exists; emails are queued; reset link expires per
     config; password rules reuse the existing policy.
   - /admin access by role `employee` redirects to /login with a message (no bare 403).
   - If P0 found a forced-password-change mechanism, use it; if not, do NOT invent one;
     list it under "open questions" in your report.

3. Account page /akun: read-only profile (name, email, tanggal masuk, atasan), change
   password (current password required, rules enforced), logout. No self-service editing
   of name/email/approver.

4. Home redirect: "/" sends guests to /login and authenticated users by role (P1).

5. Tests (Livewire/feature):
   - each role logs in at /login and lands on the right page; wrong password; throttling;
     inactive user blocked; logout; intended URL.
   - employee hitting /admin is redirected to /login; admin hitting /beranda works (P2).
   - forgot/reset works for employee, admin and super_admin; no email enumeration.
   - /akun password change validates current password and policy.
   - navigation shows Persetujuan only for approvers.

Acceptance: a real employee account can log in at /login on a 360px viewport, change
password, reset a forgotten password via email, and log out; composer check passes.
```

---

## P2 — Pengajuan (form, daftar, detail, pembatalan)

```text
PHASE P2: employee request pages. All rules come from Contracts; the form never
re-implements them (P5).

1. /pengajuan/baru (create form)
   - Fields: leave type (only types the employee may use, from a Contract), dates,
     reason, optional or required attachment per type, arrival time only for types that
     require it.
   - Live preview using the Leave dry-run Contract: counted working days (Mon-Sat minus
     holidays), balance after, quota remaining, and any rule violation in plain Indonesian.
   - Submit calls the existing submit Action through its Contract. On success show a
     confirmation and go to the detail page. On domain failure keep the input and show
     the message next to the relevant field or at the top.
   - Attachment: validated upload to the private disk through the Document module's
     Contract; no public URLs.

2. /pengajuan (my requests)
   - List newest first with status badges (Diajukan, Disetujui, Ditolak, Dibatalkan),
     type, dates, counted days; filter by status and by year; pagination; empty state.

3. /pengajuan/{id} (detail)
   - Authorization through the existing LeaveRequestPolicy; other users get a friendly
     "tidak ditemukan" page.
   - Show decision history (who, when, reason, "diproses admin atas nama atasan" marker),
     attachment link via the authorized download route, and who the approver is.
   - Cancel button following the existing cancel rules; confirmation modal; friendly
     message when cancellation is not allowed.

4. Tests (Livewire::test)
   - form shows only allowed types; late-arrival field appears only for that type;
     preview updates; rule violations (balance, quota, overlap, tenure, notice, cutoff 12:00)
     show Indonesian messages and block submit; successful submit creates exactly one
     request and the approver gets the notification.
   - employee sees only their own requests; opening someone else's returns not-found;
     approver/admin can view per policy.
   - cancel rules: submitted OK; approved future OK; approved started blocked.
   - attachment: invalid type/size rejected; stored privately.

Acceptance: manual walkthrough on a phone viewport: submit an annual-leave request and
an izin datang terlambat, see both in the list, cancel one, and see statuses and balance
update correctly; composer check passes.
```

---

## P3 — Inbox persetujuan atasan dan delegasi

```text
PHASE P3: approver features (visible only to users who are an approver or an active delegate).

1. /persetujuan inbox
   - Tabs or filters: Menunggu (default), Sudah diputuskan. Cards optimized for phones:
     requester name, type, dates, counted days, reason, attachment link, current team
     availability hint if a Contract provides it.
   - Approve: confirmation; Reject: modal with required reason. Both call the existing
     decision Actions through Contracts. Self-decision ban is enforced by the Action;
     the UI hides or disables controls for own requests and shows the domain message
     if it is attempted.
   - A delegate sees delegated requests marked "atas nama <atasan>" and the decision is
     recorded as delegated, following the existing delegation rules.
   - Approvers never see requests of people who are not their direct reports (or not
     delegated to them).

2. Delegation page (inside /persetujuan or /akun, wherever fits): set a delegate and a
   date range, revoke, see current and past delegations. Use the existing delegation
   Contract/Action: cannot delegate to self, no loops, start <= end, delegate must be an
   active employee. If P0 found delegation logic only inside Filament, extract it first.

3. Badge: pending count on the bottom navigation, refreshed by polling (wire:poll.30s).

4. Tests (Livewire::test)
   - only approvers/delegates can open /persetujuan; others get redirected/403 friendly.
   - approve decreases balance via the existing ledger flow; reject requires a reason.
   - cannot decide own request; cannot see non-reports' requests.
   - delegation: valid, self, loop, past date range, revoke; delegated decision is marked.
   - race: second approve of the same request shows a friendly "sudah diputuskan" message.

Acceptance: approver approves and rejects from a 360px viewport; employee receives the
notification; balance and history are correct; composer check passes.
```

---

## P4 — Beranda, notifikasi, dan saldo

```text
PHASE P4: home dashboard and notifications for employees.

1. /beranda
   - Cards: annual-leave balance, izin datang terlambat used/remaining this month, upcoming
     expiry warning (data from the existing warning logic), my latest 5 requests, pending
     approvals count (approvers only), today's attendance status (only if attendance
     exists), and quick actions ("Ajukan cuti/izin", "Lihat kalender").
   - Everything comes from Contracts; no queries against other modules' tables from the UI.

2. Notifications
   - Bell in the top bar with unread count, polling every 30 seconds, dropdown with the
     latest items; /notifikasi full list with mark one/all as read and links to the
     related request. Content must contain no reason/health text.
   - Reuse Laravel's database notifications and the existing Notification module classes;
     do not create new tables.

3. Tests
   - dashboard shows only the signed-in employee's data; approver-only card hidden for
     others; empty states.
   - bell count updates after a new notification, mark-as-read works, links point to
     authorized pages only; no notification of other users is visible.

Acceptance: after submitting and approving a request, the bell and Beranda reflect it
within one polling cycle; composer check passes.
```

---

## P5 — Kalender tim dan absensi

```text
PHASE P5: team calendar and attendance (build only what the domain already supports;
anything missing becomes a QUESTION in your plan, not a new feature).

1. /kalender
   - Month view that works on a phone (list-by-day fallback) showing approved and
     pending leave/izin of the employee's team (same approver or same department,
     whichever the existing Contract defines), plus holidays.
   - Privacy (P6): show person name, leave type and dates only. NEVER reasons, health
     details, attachments or balances. Pending items are visually distinct.
   - Month navigation; Sundays and holidays marked.

2. /absensi (only if the attendance domain exists)
   - Today's status with "Hadir" and "Pulang" buttons calling the existing attendance
     Contract; show server time (display timezone); handle double tap, already
     checked-in/out, and midnight edge cases with friendly messages.
   - Monthly history list; indicate late arrivals and link them to an approved izin
     datang terlambat when the domain supports that.
   - If the domain captures location, show a clear consent/notice text before the first
     use and never display raw coordinates to non-authorized roles. If it does not
     capture location, do NOT add it.
   - Corrections are not available to employees (admin side only).

3. Tests
   - calendar shows the right team members only, no sensitive fields in rendered HTML,
     holiday/Sunday marking, month navigation.
   - attendance: check-in, check-out, duplicate attempts, outside-allowed flow messages,
     history shows only own data; authorization for other users' records.

Acceptance: an employee sees who is away this week without any reason being exposed;
check-in/out works from a phone; composer check passes.
```

---

## P6 — PWA, kualitas mobile, dan QA akhir

```text
PHASE P6: PWA polish and final QA for the portal. No new features.

1. PWA (P8)
   - Verify or add: web manifest (name, short_name, icons, theme color, start_url
     /beranda, scope), a service worker that caches ONLY static assets (build files,
     icons, fonts) and a generic offline page; never cache authenticated HTML or JSON.
   - On logout, clear caches. Add a test or a documented manual check proving
     authenticated pages are not served from cache after logout.

2. Mobile quality
   - Test at 360x640 and 768 widths: no horizontal scroll, tap targets >= 44px, forms
     usable with the on-screen keyboard, sticky bottom nav does not hide content, date
     and time inputs use native pickers.
   - Accessibility basics: labels on inputs, visible focus, sufficient contrast, status
     not conveyed by color alone (badges include text).

3. Resilience
   - Friendly 404/403/419/500 pages in Indonesian for the portal; session-expired
     handling (419) returns to /login with the intended URL.
   - Polling components stop erroring noisily when the session expires.

4. Final QA
   - Write docs/PORTAL_QA.md: a manual checklist per role (employee, approver, admin who
     is also an employee, super_admin) with the steps to verify each portal page, and mark
     what you verified yourself vs. what needs me to check on a real phone.
   - Add a Pest test per portal route that asserts: guest redirected to /login; wrong role
     redirected/denied; allowed role gets 200.
   - Update docs/ACCEPTANCE_MATRIX.md with portal acceptance rows (R-numbers for portal
     features) and honest statuses.

Acceptance: composer check passes; docs/PORTAL_QA.md exists; route-level tests cover every
portal route; list of anything still unverified on real devices.
```

---

## Catatan tambahan

- **Admin juga karyawan** (keputusan P2). Admin dan super admin punya pengajuan sendiri, dan SOP melarang mereka memproses pengajuan sendiri. Karena itu mereka harus bisa memakai portal.
- **Satu sesi, satu fase.** Kalau opencode kehabisan konteks di tengah fase, minta ringkasan status, mulai sesi baru, dan lanjutkan dari daftar tugas yang tersisa.
- Setelah P6, jalankan **prompt audit** (read-only) lagi, lalu lanjut ke Fase H (deploy), dan terakhir Fase I (AI chat).
