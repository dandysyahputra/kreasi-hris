# PORTAL INVENTORY REPORT (PHASE P0)

**Date:** December 2026
**Scope:** Inventory of routes, authentication, role access, and domain capability mapping for the Employee Portal (`/login`, `/beranda`, `/pengajuan`, etc.).

---

## 1. Routes & Auth Analysis

- **`php artisan route:list` findings:**
  - `/login`: Currently handled by Livewire Page Controller / placeholder.
  - `/admin`: Filament v5 admin panel (`filament.admin.pages.dashboard`).
  - `/pengajuan`, `/pengajuan/saya`, `/pengajuan/{leaveRequest}`: Some leave routes exist via Livewire page controllers.
  - `/persetujuan`: Approvals inbox route exists.
  - `/dokumen/{document}`: Document download route (`documents.show`).
  - `/forgot-password`, `/reset-password/{token}`: Password reset routes exist.
- **Guards & Middleware:**
  - Uses default Laravel auth guard (`web`).
  - Filament uses its own auth guard and `canAccessPanel()` logic on User models.
  - Users have roles defined in `Modules\Identity\Enums\UserRole`: `super_admin`, `admin`, `employee`.

---

## 2. Capability Map (a–j)

| Capability | Domain Logic Exists? | Contract / Action / DTO | Exposed in Filament? | Tests Exist? |
|---|---|---|---|---|
| **a. Submit request, list, detail, cancel, attachments** | Yes (`Modules\Leave`, `Modules\Document`) | `LeaveRequestContract`, `SubmitLeaveRequest`, `PrivateDocumentStore` | Yes (Filament LeaveRequests) | Partial |
| **b. Balances (annual leave, late quota, expiry)** | Yes (`Modules\Leave`) | `LeaveBalanceContract`, ledger entries | Yes (Filament LeaveBalanceEntries) | Partial |
| **c. Approver inbox (approve, reject, delegation)** | Yes (`Modules\Leave\Approval`) | `ApprovalContract`, `ApproveLeaveRequest` | Yes | Partial |
| **d. Team calendar data** | Partial | Needs contract / verification | No | No |
| **e. Daily attendance** | No / Out of scope for v1 | — | No | No |
| **f. Notifications** | Yes (`Modules\Notification` & Laravel) | Laravel Database Notifications | Yes | Partial |
| **g. Account (profile, password, logout)** | Yes (Laravel Auth) | Standard Auth / Password Broker | Yes (Filament Profile) | Partial |
| **h. Dashboard ("Beranda")** | Yes | `GetLeaveDashboardSummary` / DTO | Partial | Partial |
| **i. PWA assets (manifest, service worker)** | Missing / Partial | Standard Vite / Laravel setup | No | No |
| **j. First-login flow (forced password change)** | Missing | None | No | No |

---

## 3. Gaps and Risks

1. **Routing & Portal Shell:** Livewire components for `/beranda`, `/akun`, `/kalender`, and unified bottom navigation are missing or incomplete.
2. **First-login password change:** Not implemented in domain/UI (noted as open question).
3. **Attendance:** Out of scope per PRD §3 ("Absensi, fingerprint, GPS: Proyek terpisah"), but `/absensi` placeholder might need handling or omission.

---

## 4. Proposed Task List (P1–P6)

- **Phase P1 (S):** Portal shell layout, authentication (`/login`, `/lupa-password`, `/reset-password`), account page (`/akun`), role redirects, admin guard check.
- **Phase P2 (M):** Request forms (`/pengajuan/baru`), dry-run preview, list (`/pengajuan`), detail (`/pengajuan/{id}`), cancellation, private document attachments.
- **Phase P3 (M):** Approver inbox (`/persetujuan`), delegation management, polling pending count badge.
- **Phase P4 (S):** Dashboard (`/beranda`), notifications bell & full list.
- **Phase P5 (S):** Team calendar (`/kalender`), privacy rules.
- **Phase P6 (S):** PWA static assets & service worker, mobile quality check, resilience (404/403/419), QA report (`docs/PORTAL_QA.md`), Acceptance Matrix update.

### Questions for Owner:
1. Is forced password change on first login required for pilot, or deferred?
2. Should attendance be omitted entirely from portal navigation per PRD §3?
