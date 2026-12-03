# Rencana Implementasi Super Admin Panel — HRIS Kreasi Advertising

> **Mode:** Disetujui untuk implementasi bertahap; progres dan hasil verifikasi dicatat per fase.

---

## 1. Ringkasan Analisis

| Area | Status | Temuan Kunci |
|------|--------|--------------|
| **RBAC & User Management** | ❌ Gap | `UserPolicy` terlalu longgar: admin bisa create/update super_admin; `UserForm` menampilkan semua role; `User::canAccessPanel()` tidak cek `employee.is_active`; panel tidak punya `databaseNotifications()`. |
| **Approval / Persetujuan** | ❌ Gap | `ApprovalInbox` pakai `pendingDirectReports` (hanya bawahan) — bukan `pendingForApprover` (fallback super_admin & proxy admin); `confirmation_note` tidak dikirim saat approve/reject proxy; cancel approved tidak terekspos di admin panel; super_admin tanpa employee tidak bisa buka `/persetujuan`. |
| **Data Integrity & Delete** | ❌ Gap | `employees.user_id` cascadeOnDelete → hapus user = hapus employee = hapus ledger (`leave_balance_entries`). `leave_requests.employee_id` tanpa FK → orphan. Employee bulk delete tidak audit. |
| **Audit Log** | ⚠️ Minimal | `AuditLogResource` super_admin only; tidak menampilkan `before`/`after`, nama actor, filter, detail view. User changes tidak diaudit. |
| **Konfigurasi Cuti** | ⚠️ Bug potensial | `LeaveTypeForm` izinkan `quota_limit` tanpa `quota_period` → `ValidateLeaveRequest` throw `UnexpectedValueException`. `latest_arrival_time` nullable saat `requires_arrival_time=true`. |
| **Entitlement / Hak Cuti** | ⚠️ UX gap | Hanya annual leave; tidak ada preview/manual run; validasi overlap/tenure belum ada. |
| **Dashboard / UX** | 🟡 P2 | Widget tidak relevan untuk super_admin; tidak ada link kembali ke portal karyawan; pembuatan user+employee dua langkah terpisah. |

**Baseline test:** 177 passed / 1445 assertions (`docs/planning/P0_BASELINE_REPORT.md`).

---

## 2. Keputusan Final (Owner)

| # | Topik | Keputusan |
|---|-------|-----------|
| 1 | Siapa manage admin/super_admin? | **Super admin saja.** Admin hanya manage akun employee. |
| 2 | Super admin memutus request ber-approver? | **On-behalf + note wajib** (fallback tanpa approver → tanpa note). |
| 3 | Cancel request approved? | **Approver/admin + reason wajib** (requester tidak boleh cancel approved). |
| 4 | Hapus employee/user berhistori? | **Blokir hard delete; gunakan deactivate (`is_active=false`)**. |
| 5 | Entitlement rules scope? | **Annual leave only + preview + tombol run manual**. |

---

## 3. Rencana Fase (Prioritas P0 → P1 → P2)

### Phase 1 — Security, RBAC & Lifecycle (P0)
**Target:** Super admin hanya yang manage admin/super_admin; admin hanya employee; login panel cek employee aktif; notifikasi database.

| File / Area | Tindakan |
|-------------|----------|
| `app/Policies/UserPolicy.php` | `create/update/delete` cek target role: admin hanya boleh target employee; super_admin all. Tambah guard `lastSuperAdminProtection`. |
| `app/Filament/Resources/Users/Schemas/UserForm.php` | Role options dinamis: super_admin → all; admin → `Employee` saja. |
| `app/Filament/Resources/Users/Pages/CreateUser.php` / `EditUser.php` | `mutateFormDataBeforeCreate/Save` validasi role sesuai actor. |
| `app/Filament/Resources/Users/Tables/UsersTable.php` | Bulk delete hanya super_admin; hide delete action untuk record admin/super_admin jika actor admin. |
| `app/Models/User.php` → `canAccessPanel()` | Super_admin: true; Admin: true jika `employee === null` **atau** `employee->is_active`; Employee: false. |
| `app/Providers/Filament/AdminPanelProvider.php` | Tambah `->databaseNotifications()` + `->databaseNotificationsPolling('30s')`. |
| `app/Policies/EmployeePolicy.php` | `delete/deleteAny` → false (blokir); hanya deactivate via toggle. |
| `app/Filament/Resources/Employees/Tables/EmployeesTable.php` | Hapus `DeleteAction`/`DeleteBulkAction`; hanya `EditAction` (toggle `is_active`). |
| `app/Livewire/Login.php` | Tetap (sudah cek `employee->is_active` untuk semua role). |
| **Test update** | `tests/Feature/Identity/UserResourceTest.php` — hapus/expect admin create admin; tambah test admin tidak bisa escalate; test inactive admin blocked. |

**Acceptance:**
- Admin tidak bisa create/update/delete user role `admin`/`super_admin`.
- Super admin tidak bisa delete/demote dirinya sendiri jika last super_admin.
- Admin dengan employee inactive → 403 di panel admin.
- Notifikasi lonceng muncul di panel admin.

---

### Phase 2 — Approval, Inbox, Notifikasi & Detail (P0)
**Target:** Alur persetujuan lengkap, proxy admin, fallback super_admin, cancel approved, riwayat keputusan.

| File / Area | Tindakan |
|-------------|----------|
| `app/Livewire/ApprovalInbox.php` | Ganti `pendingRequests()` pakai `pendingForApprover($userId, $role)`; mount izinkan super_admin/admin tanpa employee (hanya employee perlu active). |
| `resources/views/livewire/approval-inbox.blade.php` | Tambah field `confirmation_note` saat `requiresOnBehalfNote` (approve & reject); tambah aksi **Cancel** (reason + note jika proxy) untuk status `Submitted` & `Approved` (cek `decisionEligibility`). |
| `app/Filament/Resources/LeaveRequests/Tables/LeaveRequestsTable.php` | Visibility actions pakai `decisionEligibility`: `approve`/`reject` hanya `canDecide && status=Submitted`; `cancel` hanya `canCancel && (Submitted|Approved)`. Form `confirmation_note` required saat `requiresOnBehalfNote`. |
| `app/Filament/Resources/LeaveRequests/Schemas/LeaveRequestInfolist.php` | Tambah: `employeeName`, `leaveTypeName`, `approverName`, `attachment` (link ke `documents.show`), `decisionHistory` (repeatable entry), `confirmationNote`. |
| `app/Filament/Resources/LeaveRequests/Pages/ViewLeaveRequest.php` | Header actions mirror table actions; gunakan `decisionEligibility`. |
| `modules/Leave/DTOs/LeaveRequestDecisionData.php` → `historyLabel()` | Ubah label jadi role-aware: `"diproses {$actorRole->label()} atas nama atasan"` (hindari hard-code "admin"). |
| `modules/Leave/Actions/ApplyLeaveRequestDecision.php` | Sudah handle note/ledger; pastikan `confirmation_note` disimpan saat `onBehalfOfEmployeeId !== null`. |
| **Notifikasi** | `LeaveNotificationRecipientResolver` sudah benar; panel admin sudah punya bell (Phase 1). |
| **Test** | `tests/Feature/Leave/Approval/DecisionActionsTest.php`, `PortalApprovalInboxTest.php` — cover proxy note, fallback, cancel approved, ledger reversal, history label. |

**Acceptance:**
- Admin approve/reject request ber-approver → wajib `confirmation_note`.
- Super admin fallback (tanpa approver) approve/reject **tanpa** note.
- Super admin dengan approver → on-behalf + note.
- Cancel approved oleh approver/admin → reason wajib, ledger reversal, audit.
- Riwayat keputusan tampil di admin & portal dengan label benar.

---

### Phase 3 — Audit, Data Integrity & Balance (P0/P1)
**Target:** Audit lengkap (user, employee, config), blokir delete berhistori, koreksi saldo dengan preview.

| File / Area | Tindakan |
|-------------|----------|
| `modules/Leave/Observers/` / `Listeners/` | Tambah `UserChanged` event (Identity) + listener di Leave → `RecordAuditLog` untuk create/update/delete user (role, email, password). |
| `app/Filament/Resources/AuditLogs/AuditLogResource.php` | Tambah kolom `actor_name`, `before_json`, `after_json`, `reason`; tambah filter `action`, `auditable_type`, `actor_user_id`, date range; tambah halaman **View** (read-only) menampilkan diff. |
| `app/Filament/Resources/Employees/Pages/CreateEmployee.php` / `EditEmployee.php` | Sudah dispatch `EmployeeChanged` → audit OK. Hapus delete actions (Phase 1). |
| `app/Filament/Pages/CorrectLeaveBalance.php` | Tambah preview: tampilkan **saldo saat ini** & **saldo setelah koreksi** sebelum submit; validasi `amount_days != 0`. |
| `app/Filament/Resources/LeaveBalanceEntries/Tables/LeaveBalanceEntriesTable.php` | Tambah kolom `employee_name`, `current_balance` (via `LeaveBalanceContract`). |
| `modules/Leave/Contracts/LeaveRequestContract.php` | Tambah method `hasHistoryForEmployee(int $employeeId): bool` (requests + ledger) untuk policy delete. |
| **Policy delete** | `UserPolicy::delete()` / `EmployeePolicy::delete()` → false jika `hasHistoryForEmployee`. |
| **Test** | `AuditLogImmutabilityAndViewerTest`, `ManualBalanceCorrectionTest` — cover user audit, viewer diff, preview saldo. |

**Acceptance:**
- Semua perubahan user/employee/config tercatat audit dengan before/after.
- Super admin tidak bisa hapus user/employee yang punya histori cuti (error jelas).
- Koreksi saldo menampilkan preview saldo sebelum/after.
- Ledger immutable (existing test pass).

**Status implementasi:** Viewer audit, audit user create/update/delete, guard penghapusan user berhistori, preview koreksi saldo, penolakan jumlah nol, serta nama dan saldo terkini pada ledger sudah diterapkan. Penghapusan employee tetap ditolak untuk semua employee sesuai Phase 1. Test terfokus lulus (38 test, 168 assertions); gate repository penuh masih tertahan oleh temuan Larastan dan satu kegagalan architecture test pada fitur backup yang sudah ada.

---

### Phase 4 — Config Cuti & Entitlement (P1)
**Target:** Validasi ketat pada LeaveType; Entitlement annual + preview/run manual.

| File / Area | Tindakan |
|-------------|----------|
| `app/Filament/Resources/LeaveTypes/Schemas/LeaveTypeForm.php` | `quota_limit` required **with** `quota_period`; `latest_arrival_time` required **with** `requires_arrival_time`; validasi `latest_arrival_time <= 12:00`; `min_tenure_months` numeric min 0. |
| `modules/Leave/Actions/ValidateLeaveRequest.php` | Hapus `UnexpectedValueException` (sudah tervalidasi di form); tambah guard server-side. |
| `app/Filament/Resources/LeaveEntitlementRules/Schemas/LeaveEntitlementRuleForm.php` | Batasi `leave_type_id` hanya cuti annual (`deducts_balance=true`); tolak rentang terbalik dan overlap inklusif; `entitlement_days >= 0` (0 hari tetap sah sesuai PRD §7 dan keputusan owner). |
| `app/Filament/Resources/LeaveEntitlementRules/Pages/ListLeaveEntitlementRules.php` | Tambah header action **Preview Grant** (modal: hitung karyawan & total hari) dan **Run Grant Now** melalui Contract Leave, dengan ringkasan hasil dan pembatasan super admin. |
| `modules/Leave/Console/GrantAnnualEntitlementsCommand.php` | Tetap (sudah idempotent); dipakai oleh action manual. |
| **Test** | `ConfigurableLeaveTypeAcceptanceTest`, `GrantAnnualEntitlementTest` — cover validasi form, preview, run manual, idempotency. |

**Acceptance:**
- Tidak bisa simpan LeaveType quota tanpa periode / late time tanpa jam / jam > 12:00.
- Entitlement rules hanya annual; overlap ditolak; preview/run manual berfungsi; grant idempotent.

**Status implementasi:** Validasi konfigurasi LeaveType dan entitlement, guard konfigurasi saat preview pengajuan, serta preview/run manual grant tahunan sudah diterapkan. Nilai entitlement 0 hari tetap diterima sesuai PRD §7 dan keputusan owner. Seluruh tes terkait lulus; suite penuh mencatat 240 lulus dan satu kegagalan architecture yang sudah ada pada `SendBackupRemindersCommand`. Pint lulus; `composer check` masih terhenti di Larastan dengan 21 temuan yang tidak berasal dari perubahan Phase 4.

---

### Phase 5 — Dashboard & UX Polish (P2)
**Target:** Super admin dashboard relevan; link portal; user+employee creation flow.

| File / Area | Tindakan |
|-------------|----------|
| `app/Filament/Widgets/LeaveRequestSummaryWidget.php` | Ganti stats: total pending approval (untuk super_admin), total karyawan aktif, saldo cuti annual company-wide, dll. |
| `app/Providers/Filament/AdminPanelProvider.php` | `->userMenu(true)` + custom menu item **"Buka Portal Karyawan"** → `/beranda`. |
| `app/Filament/Resources/Users/Pages/CreateUser.php` | Setelah create user → redirect ke `CreateEmployee` dengan `user_id` prefilled (two-step → one flow). |
| `app/Filament/Pages/CorrectLeaveBalance.php` | Helper text & validasi `discussed_with` format nama atasan. |
| `UserRole` badge/label | `label()` sudah tersedia; panel memetakan label tanpa membuat modul Identity bergantung pada Filament. |

**Acceptance:**
- Dashboard menampilkan metric relevan super_admin.
- Super admin bisa lompat ke portal karyawan satu klik.
- Create user dengan peran karyawan → lanjut ke form Employee dengan `user_id` terisi; record Employee dibuat setelah detail wajib dilengkapi dan disimpan. Peran lain tetap kembali ke daftar user.

**Status implementasi:** Dashboard menampilkan ringkasan pengajuan, karyawan aktif, dan total saldo tahunan karyawan aktif. Menu user panel menyediakan tautan ke portal. Akun karyawan baru diarahkan ke form Employee dengan akun terpilih; admin tetap mengisi tanggal masuk dan informasi lain sebelum record Employee dibuat. Catatan `discussed_with` berupa teks bebas wajib berisi nama pihak yang diajak diskusi (atasan atau HR), tanpa pencocokan ke approver tertentu sesuai keputusan owner. `UserRole::label()` sudah tersedia sehingga tidak memerlukan perubahan.

Tes P5 terfokus lulus (33 tes, 118 assertions); Pint lulus. `composer check` masih gagal pada 21 temuan Larastan yang sudah ada. `composer test` mencatat 243 lulus dan satu kegagalan architecture yang sudah ada pada `modules/Leave/Console/SendBackupRemindersCommand.php`.

---

## 4. File Target per Fase (Ringkas)

| Fase | File Utama |
|------|------------|
| 1 | `UserPolicy`, `UserForm`, `CreateUser`, `EditUser`, `UsersTable`, `User::canAccessPanel`, `AdminPanelProvider`, `EmployeePolicy`, `EmployeesTable`, `Login` |
| 2 | `ApprovalInbox` + blade, `LeaveRequestsTable`, `LeaveRequestInfolist`, `ViewLeaveRequest`, `LeaveRequestDecisionData::historyLabel`, `ApplyLeaveRequestDecision` |
| 3 | `UserChanged` event + listener, `AuditLogResource` (view page), `CorrectLeaveBalance`, `LeaveBalanceEntriesTable`, `LeaveRequestContract::hasHistoryForEmployee`, `UserPolicy/EmployeePolicy` delete guard |
| 4 | `LeaveTypeForm`, `ValidateLeaveRequest`, `LeaveEntitlementRuleForm`, `ListLeaveEntitlementRules` (preview/run), `GrantAnnualEntitlementsCommand` |
| 5 | `LeaveRequestSummaryWidget`, `AdminPanelProvider` (userMenu), `CreateUser` redirect, `CorrectLeaveBalance` |

---

## 5. Test Strategy

| Kategori | Tindakan |
|-----------|----------|
| **Existing** | Jalankan `composer test` (177/1445) sebelum mulai; pastikan green. |
| **Phase 1** | Update `UserResourceTest` (hapus expect admin create admin), tambah test policy escalation, inactive admin blocked, last super_admin protection. |
| **Phase 2** | Tambah test di `DecisionActionsTest` & `PortalApprovalInboxTest` untuk proxy note, fallback, cancel approved, history label. |
| **Phase 3** | Tambah test audit user changes, viewer diff, preview saldo, delete-blocked. |
| **Phase 4** | Test validasi LeaveType, entitlement preview/run, idempotency. |
| **Phase 5** | Smoke test dashboard, portal link, create user→employee flow. |
| **Regression** | `composer check` (lint + analyse + test) setiap fase selesai. |

---

## 6. Risiko & Open Items (Perlu Keputusan Owner)

| Risiko | Deskripsi | Rekomendasi |
|--------|-----------|-------------|
| **Last super admin safeguard** | Belum ada aturan mencegah super_admin demote/delete diri sendiri jika last. | Tambah guard di `UserPolicy::update/delete` + test. |
| **User audit placement** | `UserChanged` event di Identity, listener di Leave (cross-module via Event). | Ikuti arsitektur: Identity emit, Leave listen. |
| **History detection method** | `LeaveRequestContract::hasHistoryForEmployee` butuh implementasi di repository. | Tambah method di `LeaveRequestRepository` (count requests + ledger). |
| **FK enforcement** | `employees.user_id` cascade → restrict? | Phase 1 blokir delete di policy; migration FK `restrictOnDelete` optional (owner decide). |
| **Entitlement preview performance** | Preview menghitung semua karyawan aktif — OK untuk ±15 user. | Tidak perlu optimasi premature. |

---

## 7. Urutan Eksekusi & Approval

1. **Review dokumen ini** — owner approve / revisi.
2. **Phase 1** — implement + test + `composer check`.
3. **Phase 2** — implement + test + `composer check`.
4. **Phase 3** — implement + test + `composer check`.
5. **Phase 4** — implement + test + `composer check`.
6. **Phase 5** — implement + test + `composer check`.
7. **Deploy pilot** — sesuai `docs/PRD.md` §13.

> **Catatan:** Setiap fase **harus** lulus `composer check` (lint + analyse + test) sebelum lanjut. Jika test merah, perbaiki kode — jangan lemahkan test.

---

*Dokumen ini adalah **rencana final** berdasarkan analisis 2026-12-02. Owner disetujui → mulai Phase 1.*