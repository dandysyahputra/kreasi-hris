# Analisis Project — HRIS Kreasi Advertising

| | |
|---|---|
| Tanggal analisis | 30 November 2026 |
| Sumber utama | `AGENTS.md`, `docs/PRD.md`, kode di working tree |
| Spec pendukung | Tidak ada `TDD.md` / `ERD.md` di folder `docs`; hanya `docs/PRD.md` |
| Status kode | Working tree aktif; sebagian besar implementasi belum di-commit |
| Verifikasi | `composer check` lulus: Pint passed, PHPStan 0 error, Pest 63/63 (330 assertions) |

---

## 0. Ringkasan eksekutif

1. **Fondasi teknis sudah solid.** Laravel 13 + PHP 8.3 + Filament 5 + Livewire + Pest + Pint + Larastan sudah terpasang. Composer script `test`, `lint`, `analyse`, `check` sesuai `AGENTS.md:23-29`. `composer check` lulus tanpa error.
2. **Fondasi domain Leave sudah terbangun, tetapi lifecycle belum selesai.** Ledger, aturan hak, perhitungan hari, kalender libur, form pengajuan, overlap check, dan audit sebagian sudah ada. Namun tidak ada action approve/reject/cancel, tidak ada `leave_request_decisions`, dan ledger tidak pernah mencatat `Usage`/`Reversal` dari siklus pengajuan. Tanpa ini, pilot tidak bisa berjalan end-to-end.
3. **Modul Notification, Ai, dan Identity masih kosong.** Hanya provider stub dan `.gitkeep`. R9, R13, R14, R15 seluruhnya missing.
4. **Ada konflik spec nyata antara `AGENTS.md` dan `docs/PRD.md`**, terutama: jumlah modul, definisi hari kerja, status awal pengajuan, fallback persetujuan, peran HR/Spatie, stack yang "masih TBC", dan cakupan AI/RAG.
5. **Sebagian konflik sudah diperbaiki di working tree tetapi belum di-commit**: modul `Approval` dipindah ke dalam `Modules\Leave\Approval` sesuai PRD. Lihat `bootstrap/providers.php` dan penghapusan `modules/Approval/*`.
6. **Test hijau bukan berdasarkan requirement lengkap.** 63 test hanya meng-coverage bagian yang sudah dibangun. Tidak ada test untuk approval, notifikasi, koreksi saldo super admin, kuota terlambat, atau AI.

---

## 1. Snapshot implementasi

### 1.1 Perubahan yang sudah ada

Commit terakhir: `0823b7a identity: bootstrap laravel modular monolith and R1 admin access`.

Working tree menambahkan sejumlah besar file tanpa commit baru. Ringkasan:

- Modul di-refactor: `Approval` dihapus, approval masuk ke `Modules\Leave\Approval`.
- Migration baru: `employees`, `leave_types`, `leave_entitlement_rules`, `leave_balance_entries`, `audit_logs`, `holidays`, `leave_requests`, `documents`.
- Action/domain Leave: `CalculateLeaveDays`, `GrantAnnualEntitlement`, `SubmitLeaveRequest`, `PostLeaveBalanceEntry`, `SyncHolidaysFromApi`, repository/contract/DTO/enum.
- UI: form Livewire `/pengajuan`, resource Filament untuk Users, Employees, LeaveTypes, LeaveEntitlementRules.
- Dokumen privat: `DocumentStore`, `PrivateDocumentStore`, model `Document`.
- Seed default jenis cuti dan aturan hak sesuai `docs/PRD.md` §7, dengan flag `[ASUMSI]/[VERIFIKASI]`.
- Test: 63 test di `tests/Unit`, `tests/Feature`, `tests/Architecture`.

### 1.2 Status tiap modul

| Modul | Status | Bukti | Catatan |
|---|---|---|---|
| Identity | Stub + enum saja | `modules/Identity/Enums/UserRole.php:7`, `modules/Identity/Providers/IdentityServiceProvider.php:9` | `IdentityContract` yang dijanjikan `modules/Identity/AGENTS.md:5` tidak ada. User actually ada di `app/Models/User.php`. |
| Employee | Terpakai | `modules/Employee/Models/Employee.php:14`, `modules/Employee/Actions/EmployeeRepository.php:12`, `modules/Employee/Contracts/EmployeeContract.php:9` | Employee data + training calculation + contract. Ada relasi lintas modul ke `App\Models\User` di `modules/Employee/Models/Employee.php:37-40`. |
| Leave | Paling lengkap | `modules/Leave/Providers/LeaveServiceProvider.php:21-40` | Ledger, aturan hak, hitung hari, holiday sync, submit form, approval state machine. Belum ada eksekusi approval. |
| Approval | Bukan modul lagi | `modules/Leave/Approval/RequestStatusMachine.php:9` | Sesuai PRD §9. Perubahan masih uncommitted. |
| Notification | Stub | `modules/Notification/Providers/NotificationServiceProvider.php:9-13` | Tidak ada Notification class, event, listener, mail, in-app bell, atau tabel tambahan. |
| Document | Terpakai sebagian | `modules/Document/Actions/PrivateDocumentStore.php:14`, `modules/Document/Contracts/DocumentStore.php:10` | Simpan/hapus dokumen privat sudah ada. Route otorisasi untuk mengunduh/serving belum ada. |
| Ai | Stub | `modules/Ai/Providers/AiServiceProvider.php:9-13` | R13 belum dimulai. |

### 1.3 Fondasi teknis yang sudah benar

- PSR-4 `Modules\\` → `modules/` di `composer.json:30-36`.
- Provider terdaftar di `bootstrap/providers.php:12`, termasuk Filament.
- Queue database bawaan tersedia via `.env.example:41` dan `config/queue.php`.
- Timezone: `APP_TIMEZONE=UTC` + `APP_DISPLAY_TIMEZONE=Asia/Jakarta` di `.env.example:7-8`; konfigurasi di `config/app.php`.
- Scheduler harian `leave:grant-annual-entitlements` di `routes/console.php:11-15`.
- Command `leave:sync-holidays --year` di `modules/Leave/Console/SyncHolidaysCommand.php:11`.
- Policy admin panel: `app/Models/User.php:26-38`, `app/Policies/*Policy.php`.
- Architecture test dasar: `tests/Architecture/ModuleBoundariesTest.php:15-58`, `tests/Architecture/CodeConventionsTest.php`.

---

## 2. Pemetaan requirement PRD vs implementasi

Legenda: **IMPLEMENTED** = end-to-end sesuai acceptance; **PARTIAL** = fondasi ada tetapi acceptance belum lengkap; **MISSING** = tidak ada kode.

### 2.1 P0 — wajib pilot

| Req | Status | Bukti implementasi | Yang belum / salah |
|---|---|---|---|
| R1 Autentikasi & peran | PARTIAL | Login/reset Filament di `app/Providers/Filament/AdminPanelProvider.php:32-33`; role enum di `modules/Identity/Enums/UserRole.php:7`; gate 403 di `app/Models/User.php:26-38`; test `tests/Feature/Identity/AdminPanelAccessTest.php:34-41` | Tidak ada Policy/authorization untuk membaca pengajuan. `LeaveRequestContract::find()` di `modules/Leave/Actions/LeaveRequestService.php:24-29` tidak memeriksa pemilik/team. Acceptance "atasan lain ditolak" belum bisa dipenuhi. |
| R2 Data karyawan | PARTIAL | Migration `2026_11_30_061757_create_employees_table.php:15-18`; CRUD Filament; `Employee::hasCompletedTraining()` di `modules/Employee/Models/Employee.php:47-55`; test `tests/Unit/Employee/EmployeeTrainingTest.php:13-20` | `hasCompletedTraining()` tidak dipakai di `SubmitLeaveRequest.php:42-73`. Tidak ada penolakan jenis yang belum berhak. |
| R3 Jenis pengajuan konfigurabel | PARTIAL | `leave_types` migration; schema Filament `app/Filament/Resources/LeaveTypes/Schemas/LeaveTypeForm.php:22-74`; seeder `modules/Leave/database/seeders/LeaveTypeSeeder.php:22-95`; form mengambil active types di `app/Livewire/LeaveRequestForm.php:141-145` | `quota_limit`/`quota_period` tersimpan tetapi tidak ditegakkan. Tidak ada tenure requirement per jenis. Tidak ada approval-flow config. `admin` biasa bisa create/update lewat `app/Policies/LeaveTypePolicy.php:23-31`, padahal PRD R3 minta super_admin. |
| R4 Aturan hak masa kerja | PARTIAL | Seeder 3 band di `LeaveEntitlementRuleSeeder.php:24-41`; `GrantAnnualEntitlement.php:45-83`; command harian; idempotency via reference key `GrantAnnualEntitlement.php:73-83`; test `tests/Feature/Leave/GrantAnnualEntitlementTest.php:22-129` | Tidak ada expiry/reconciliation. Dengan seed default, karyawan 12 bulan bisa menerima 6 + 12 = 18 hari, bukan 12/tahun tanpa carry-over. Aturan bisa diubah `admin`, bukan hanya super_admin. |
| R5 Form & hitung hari | PARTIAL | Form Livewire `app/Livewire/LeaveRequestForm.php`; `CalculateLeaveDays.php:33-45`; holiday exclusion; test `CalculateLeaveDaysTest.php:15-60` | Hitung hari sudah sesuai PRD (Senin–Sabtu, Minggu libur). Bug: `SubmitLeaveRequest.php:114` memakai `diffInDays` unsigned sehingga backdating bisa lolos dari min-notice. Tidak ada test min-notice. |
| R6 Izin datang terlambat | PARTIAL | Seed 3 kali/bulan, occurrence di `LeaveTypeSeeder.php:50-60`; `SubmitLeaveRequest.php:58-65` menghitung 1 occurrence | Tidak ada field jam tiba di `SubmitLeaveRequestData.php:11-19` dan form. Tidak ada cutoff 12:00, kuota 3/bulan, atau satu kejadian/hari. Baru ada test seeder `LeaveTypeSeederTest.php:20-25`. |
| R7 Ledger saldo | PARTIAL | Migration `2026_11_30_065227_create_leave_balance_entries_table.php:13-28` dengan unique idempotency; `PostLeaveBalanceEntry.php:27-62`; `LeaveBalanceRepository.php:13-24` = SUM; test `LeaveBalanceLedgerTest.php:25-82` | `SubmitLeaveRequest.php:75-103` hanya membuat `leave_requests`. Tidak ada post `Usage` saat approve atau `Reversal` saat cancel. Tidak ada expiry entry. Saldo tidak pernah berkurang lewat alur aplikasi. |
| R8 Persetujuan satu tahap | PARTIAL | `RequestStatusMachine.php:14-30` + enum `RequestStatus`; test `tests/Unit/Leave/RequestStatusMachineTest.php:13-37` | `canTransition()` tidak dipakai di production. Tidak ada action approve/reject/cancel, route, policy, `leave_request_decisions`, alasan penolakan, resolusi `approver_id`, self-approval guard, atau alur admin atas nama atasan + catatan wajib. |
| R9 Notifikasi | MISSING | Provider kosong `modules/Notification/Providers/NotificationServiceProvider.php:11-13`; queue DB tersedia tapi tidak dipakai | Tidak ada in-app bell/list/unread, email notification, event/listener, tabel notifikasi aplikasi, atau worker schedule. |
| R10 Kalender libur | PARTIAL | `holidays` migration; `HolidayCalendarRepository.php:13-27`; `SyncHolidaysFromApi.php:16-98`; command; dipakai hitung hari | Tidak ada Filament CRUD untuk admin mengelola libur. Sync tidak dijadwalkan. Tidak ada audit perubahan holiday. Bergantung API eksternal `services.libur` yang tidak disetujui eksplisit di PRD. |
| R11 Koreksi saldo manual | PARTIAL | `PostLeaveBalanceEntry.php:23-25` mewajibkan actor + reason untuk Adjustment; audit di `:53-59` | Tidak ada role check super_admin, tidak ada field "didiskusikan dengan", tidak ada UI/resource koreksi. |
| R12 Audit log | PARTIAL | `audit_logs` migration; `RecordAuditLog.php:16-33`; observer aturan hak `LeaveEntitlementRuleObserver.php:14-49`; audit submit di `SubmitLeaveRequest.php:95-100`; test `LeaveEntitlementAuditLogTest.php:17-31` | Baru mencakup submit, ledger entry, perubahan aturan hak. Belum ada audit untuk employee, leave type, holiday, keputusan approval, akses/download dokumen. Tidak ada viewer atau perlindungan immutability. |

### 2.2 P1 / P2 / non-fungsional

| Req | Status | Bukti / catatan |
|---|---|---|
| R13 AI chat | MISSING | `modules/Ai/*` hanya `.gitkeep`; tidak ada Contract, DTO, redaksi prompt, redaction, rate limit, dry-run, preview/confirm, fake test. |
| R14 Kalender cuti tim | MISSING | Tidak ada page/widget/view. |
| R15 Rekap bulanan + export | MISSING | Tidak ada action/report/export. |
| REST API Sanctum (P2) | MISSING | Sesuai rencana, belum dibutuhkan; arsitektur Action sudah memungkinkan. |
| Queue DB + cron | PARTIAL | Driver ada, tapi tidak ada notifikasi yang di-queue dan scheduler hanya entitlement. |
| Shared hosting | BELUM DIVERIFIKASI | PRD §14.1 masih blokir: versi PHP hosting, ekstensi, SSH/Composer, document root, batas email. |
| Backup + restore test | MISSING | PRD §11 menyaratkan; tidak ada script/dokumentasi implementasi. |
| Privasi lampiran | PARTIAL | Private disk + cleanup sudah ada; serving/route otorisasi belum ada. |

---

## 3. Yang sudah dikerjakan dengan baik

1. **Arsitektur modular & boundary test awal** — `composer.json:30-36`, `bootstrap/providers.php:12`, `tests/Architecture/ModuleBoundariesTest.php:15-58`.
2. **Ledger saldo benar secara struktural** — idempotency key dan lock di `PostLeaveBalanceEntry.php:27-39`; saldo = SUM, bukan update in-place.
3. **Working-day calculation deterministik & murni** — `CalculateLeaveDays.php:12-46`, dengan test untuk Jumat–Senin = 3 dan libur.
4. **Pemberian hak berbasis data + idempotent** — `GrantAnnualEntitlement.php:18-43`, seeder aturan masa kerja, command harian.
5. **Form pengajuan karyawan sudah bisa dipakai untuk submit dasar** — validasi, pilih jenis aktif, hitung hari, tampil saldo, cek saldo, overlap, attachment required, cleanup dokumen gagal.
6. **Dokumen sensitif tidak publik** — `PrivateDocumentStore.php:14-52` memakai disk `private` dan menyimpan metadata saja.
7. **Audit sudah dimulai** — submit, ledger, perubahan entitlement rule.
8. **Role/akses admin panel** — employee 403, super admin vs admin differentiate di policy, user CRUD.
9. **Tooling lengkap & hijau** — `composer check`: Pint, PHPStan level 5, 63 Pest tests.

---

## 4. Yang belum dikerjakan (diurutkan menurut risiko pilot)

### 4.1 Blokir pilot — harus selesai sebelum Rilis

1. **Eksekusi approval end-to-end (R8).** Tambah Action approve/reject/cancel, tabel `leave_request_decisions`, rejection reason, resolusi approver dari `employees.approver_id`, larangan self-approval, dan alur admin atas nama atasan dengan catatan wajib. Sekarang `RequestStatusMachine` hanya data, tidak mengubah state.
2. **Ledger lifecycle (R7).** `Approve` harus mem-post `Usage`; `Cancel` setelah approve harus mem-post `Reversal`. Tanpa ini saldo hanya angka statis dan acceptance R7 gagal.
3. **Notifikasi (R9).** Modul Notification masih kosong. Perlu event dari submit/approve/reject/cancel, listener queued database, mail channel, dan komponen in-app bell + unread count.
4. **Aturan izin terlambat (R6).** Tambah `arrival_time` (atau setara), cutoff ≤ 12:00, kuota 3/bulan kalender, satu kejadian/hari. Sekarang jam 12:30 dan ke-4 akan diterima.
5. **Gate hak & kuota (R2/R3/R4).** Hubungkan `hasCompletedTraining()` dan `quota_limit/quota_period` ke submit. Tambah penolakan dengan pesan jelas.
6. **Role boundary (R3/R4/R11).** `admin` saat ini bisa mengubah leave types dan aturan hak. PRD menetapkan super_admin. Koreksi saldo juga belum punya action super-admin + catatan diskusi.
7. **Serving dokumen privat.** `routes/web.php:6-12` hanya root + form. Tambah route unduh dengan Policy: pemohon, atasan, admin/super_admin; audit akses.
8. **Perbaiki dua bug logika:**
   - Min-notice memakai `diffInDays` unsigned di `SubmitLeaveRequest.php:114`.
   - Potensi over-grant entitlement: 6 hari di 3 bulan + 12 hari di 12 bulan tanpa expiry/reconciliation (`GrantAnnualEntitlement.php:73-83`).
9. **Kalender libur admin (R10).** Tambah CRUD Filament, jadwalkan sync, audit perubahan.
10. **Audit menyeluruh (R12).** Employee, leave type, holiday, decision, document access.

### 4.2 Setelah pilot stabil

- R13 AI chat: provider contract, redaction, validasi JSON ketat, dry-run memakai action yang sama dengan form, preview tanpa mutasi, rate limit, fallback manual, fake provider test.
- R14 kalender cuti tim.
- R15 rekap bulanan CSV/Excel.
- Backup database + lampiran dan uji restore.
- Verifikasi hosting/open questions PRD §14.

---

## 5. Konflik antara `AGENTS.md` dan `docs/PRD.md`

Catatan: konflik lama "Approval sebagai modul terpisah" sudah diperbaiki di working tree. `AGENTS.md:43,74` dan `modules/Leave/AGENTS.md` sekarang menyatakan approval berada di dalam Leave, sama seperti PRD §9. Perubahan ini belum di-commit.

| ID | Topik | AGENTS.md | PRD.md | Dampak / keputusan |
|---|---|---|---|---|
| C1 | Jumlah & nama modul | `AGENTS.md:39-46` mendefinisikan 6 modul: Identity, Employee, Leave, Notification, Document, Ai | PRD §9: "Empat modul saja": Employee, Leave, Notification, Ai | Konflik struktur. Kode sudah mengikuti 6 modul dan architecture test juga 6 modul (`ModuleBoundariesTest.php:17-24`). Putuskan: update PRD ke 6 modul, atau gabungkan Identity/Document ke modul lain + update test. |
| C2 | Definisi hari kerja | `AGENTS.md:99`: "excludes weekends" = Sabtu + Minggu | PRD R5: Senin–Sabtu, Minggu libur; acceptance Jumat–Senin = 3 | Konflik domain berdampak langsung ke saldo. Implementasi & test mengikuti PRD (`CalculateLeaveDays.php:38`, `CalculateLeaveDaysTest.php:15-24`). Rekomendasi: ubah AGENTS ke "Minggu + holiday", karena PRD lebih spesifik dan sudah ada acceptance. |
| C3 | Status awal pengajuan | `AGENTS.md:100`: `draft → submitted → approved/rejected/cancelled` | PRD R8: pengajuan langsung ke approver; R5/R8 tidak punya draft UI; status yang disebut tetap sama | Implementasi `initialStatus()` = Submitted (`RequestStatusMachine.php:22-25`). Putuskan apakah Draft adalah state nyata yang perlu UI/save-draft, atau hanya nama enum untuk transisi future. |
| C4 | Fallback approver | `AGENTS.md:103`: approver missing/on leave → escalate per configured fallback; `AGENTS.md:97` approval flow ikut konfigurasi jenis | PRD R8: admin memproses atas nama atasan setelah konfirmasi + catatan wajib; PRD §3: approval multi-level di luar cakupan | Dua model berbeda. Implementasi belum keduanya. Putuskan satu: admin-proxy satu tahap (PRD) atau configurable escalation (AGENTS). |
| C5 | Peran HR & permission | `AGENTS.md:161`: "HR = final verifier/administrator"; `AGENTS.md:18`: roles/permissions via Spatie, confirm before adding | PRD §4: tidak ada HR khusus; peran `employee/admin/super_admin`; atasan = relasi approver; R1 eksplisit "tidak perlu package permission" | Implementasi memakai enum `UserRole`, bukan Spatie. Rekomendasi: hapus "HR final verifier" dari glossary dan nyatakan eksplisit di AGENTS bahwa role adalah enum, tanpa Spatie. |
| C6 | Stack & keputusan owner | `AGENTS.md:19`: database engine, frontend, hosting, AI provider "to be confirmed — do not choose" | PRD header: Laravel stabil, MySQL, Filament + Livewire, shared hosting. PRD §11 memakai queue DB/cron | Kode sudah memilih MySQL/Filament/Livewire/shared hosting. AGENTS ketinggalan. Update AGENTS setelah owner mengonfirmasi; hapus status TBC untuk keputusan yang sudah dijawab. |
| C7 | Cakupan AI | `AGENTS.md:7` menyebut policy assistant; `modules/Ai/AGENTS.md:3` menjadikan policy-assistant sebagai purpose; `AGENTS.md:124` mewajibkan kutipan sumber | PRD §3: asisten kebijakan (RAG) non-goal, P2 setelah ada peraturan; PRD §9: modul Ai kosong dulu; R13 hanya pengajuan chat | Konflik scope. Rekomendasi: tandai policy assistant sebagai P2 di AGENTS; v1 hanya natural-language pre-fill. |
| C8 | Model data notifikasi | `modules/Notification/AGENTS.md:7` menyebut owns delivery log & preference tables | PRD §10: `notifications` bawaan Laravel saja | Konflik minor tetapi menentukan schema. Putuskan apakah perlu tabel preference/delivery log di v1. Kode saat ini belum membuat keduanya. |
| C9 | Standar testing & tempo | `AGENTS.md:108-109`: setiap Action diuji happy path, validation, authorization, edge case; `AGENTS.md:131`: satu modul + satu fitur per task | PRD §13: target 1 minggu, hari 3–4 menggabungkan beberapa modul/feature, boleh memotong fitur tertentu | Ketegangan proses, bukan aturan domain. Perlu disepakati acceptance bar: exhaustive untuk Action kritis (ledger, working days, status, overlap, approval) vs minimal untuk CRUD. |
| C10 | Detail deployment | PRD §11 mengakhiri dengan "Detail ada di `AGENTS.md`" | `AGENTS.md` tidak memiliki bagian deployment; hosting justru ditandai TBC di `:19` | Cross-reference mati. Tambahkan bagian deployment di AGENTS (cron, queue DB, build assets, polling, backup) setelah C6 diputuskan. |
| C11 | Redis / shared hosting | Tidak ada panduan Redis di AGENTS | PRD §11 menjadi kalimat ambigu: "tanpa proses yang berjalan terus-menerus (tidak ada Horizon/Reverb) ada redis" | Perlu klarifikasi: Redis tersedia atau tidak? Jika ada, apakah dipakai untuk cache/queue? Kode saat ini memakai queue database. |

### 5.1 Ketidaksesuaian dokumen internal yang memengaruhi konflik di atas

- PRD status `:5` menyatakan "sudah memuat jawaban owner", tetapi §14 masih mencantumkan blokir owner/pimpinan dan banyak angka `[ASUMSI]/[VERIFIKASI]` (§7). `AGENTS.md:95` sudah benar menyebut seed values pending verification.
- PRD §7 memberi angka default cuti, tapi tidak ada keputusan final soal carry-over, siklus, batas sakit, dan jenis yang boleh saat training (§14.4-14.7).
- `modules/*/AGENTS.md` menjanjikan API yang belum ada: `IdentityContract`, `Notifier`, `AiProvider`, `Document events`, `employee events`. Ini bukan konflik dengan PRD, tetapi kontrak modul belum nyata.

---

## 6. Implementasi yang melanggar atau belum mengikuti spec

| Temuan | Bukti | Severity | Koreksi |
|---|---|---|---|
| Relasi Eloquent lintas modul | `app/Models/User.php:40-43` (`hasOne(Employee)`), `modules/Employee/Models/Employee.php:37-40` (`user()`) | High | Simpan `user_id`, akses lewat `IdentityContract`/`EmployeeContract`, atau update aturan jika relasi ini disengaja. |
| Architecture test hanya memindai `modules/`, tidak `app/` | `ModuleBoundariesTest.php:63-78` | High | Perluas scope ke `app/` atau nyatakan app shell sebagai pengecualian eksplisit. |
| Business logic & validasi di Livewire | `app/Livewire/LeaveRequestForm.php:72-88`, `:196-229`, `:251-265` | Medium | Pindahkan hitung hari/validasi domain ke Action/Form Request. Komponen boleh mengorkestrasi. |
| Import Action internal dari app shell | `app/Livewire/LeaveRequestForm.php:18` mengimpor `Modules\Leave\Actions\CalculateLeaveDays` | Medium | Expose lewat Contract atau service publik Leave. |
| Policy adapter di `app/Policies`, bukan `modules/*/Policies` | `app/Policies/LeaveTypePolicy.php:11` vs `AGENTS.md:55` | Low | Pindahkan policy ke modul pemilik atau update AGENTS. |
| `strict_types=1` tidak universal | Generated Filament pages, `routes/web.php:1-3`, `bootstrap/app.php:1-3`; aturan `AGENTS.md:82` | Low | Tambahkan atau batasi aturan secara eksplisit. |
| Action bukan single public method | `GrantAnnualEntitlement.php:18` + `:45` (`tenureMonths()` publik); aturan `AGENTS.md:83` | Low | Jadikan private dan pindahkan test ke perilaku `handle()`. |
| Timezone hard-coded di domain | `SubmitLeaveRequest.php:108`, `GrantAnnualEntitlementsCommand.php:25-28`; sementara `config/app.php` dikonfigurasi | Low | Baca dari config atau konsistensi dokumentasi. |
| External holiday API ditambahkan tanpa keputusan owner | `config/services.php:38`, `.env.example:70-71`; PRD R10 hanya menyebut admin mengelola kalender | Medium | Konfirmasi provider/API key/kebijakan data atau hapus ketergantungan. |
| Seed super admin memakai password hardcoded | `database/seeders/DatabaseSeeder.php:24-32` | Medium | Pastikan seeder hanya local/dev dan password tidak dipakai produksi. |
| Welcome page masih bawaan Inggris | `resources/views/welcome.blade.php:53`; UI language Indonesian di `AGENTS.md:10` | Low | Ganti dengan landing/redirect ke login/pengajuan. |
| Tidak ada route serving dokumen | `routes/web.php:6-12` vs `modules/Document/AGENTS.md:11` dan PRD §11 | High | Tambah route otorisasi + audit. |

---

## 7. Risiko utama sebelum pilot

1. **Approval mati → tidak ada keputusan, tidak ada notifikasi, tidak ada saldo terpakai.** `RequestStatusMachine.php:27` belum dipanggil di production code.
2. **Saldo tidak pernah berubah dari pengajuan.** `SubmitLeaveRequest.php:75-103` hanya insert request.
3. **Kuota terlambat & cut-off tidak ditegakkan** — acceptance R6 pasti gagal jika diuji.
4. **Over-grant entitlement** — 6 + 12 hari tanpa expiry/carry-over logic.
5. **Backdating bisa menghindari min-notice** karena `diffInDays` unsigned.
6. **Admin bisa mengubah konfigurasi yang seharusnya super-admin-only.**
7. **Lampiran kesehatan tidak punya route akses terkontrol** → pelanggaran PRD §11 / AGENTS §8.
8. **Test hijau bisa menyesatkan** karena fitur kritis belum punya test sama sekali.
9. **Spec belum terkunci** (C1–C11) → agent berikutnya bisa memilih interpretasi berbeda lagi.

---

## 8. Keputusan yang perlu diminta ke owner

Blokir sebelum lanjut implementasi:

1. Modul: **4 seperti PRD** atau **6 seperti AGENTS/kode**?
2. Hari kerja: **Senin–Sabtu (PRD)** atau **Senin–Jumat (AGENTS)**?
3. Status awal: **langsung Submitted (PRD/kode)** atau **Draft dulu (AGENTS)**?
4. Approver tidak tersedia: **admin-proxy + catatan konfirmasi (PRD)** atau **fallback/escalation terkonfigurasi (AGENTS)**?
5. Stack: konfirmasi MySQL + Filament + Livewire + shared hosting + Redis? Lalu update AGENTS.
6. AI v1: **hanya chat pre-fill (PRD)** atau **termasuk policy assistant/RAG (AGENTS)**?
7. Notifikasi: pakai tabel Laravel bawaan saja atau tambah delivery log/preference?
8. Sahkan angka default §7 dan jawaban §14.4-14.10.
9. Acceptance test: exhaustive semua Action atau fokus Action kritis saja?

---

## 9. Verifikasi yang dijalankan

```text
composer check
pint      : passed
phpstan   : passed, 0 errors
pest      : passed, 63 tests, 330 assertions, 4025 ms
```

Catatan: verifikasi ini membuktikan kode yang ada konsisten dengan test yang ada, **bukan** bahwa seluruh PRD terpenuhi. Tidak ada test untuk R8 approval execution, R9 notifications, R11 super-admin correction, R6 quota/cutoff, R13 AI, atau route privasi dokumen.

---

## 10. Rekomendasi urutan kerja berikutnya

1. Kunci keputusan owner di §8 dan sunting `AGENTS.md` / `docs/PRD.md` agar tidak saling bertentangan.
2. Implementasikan approval + decision history + ledger `Usage`/`Reversal` + notifikasi event dalam satu fase yang saling terkait.
3. Implementasikan R6 dan gate hak/kuota/tenure di Action yang sama dengan form.
4. Rapikan role super_admin, koreksi saldo, CRUD holiday, audit menyeluruh, dan route dokumen privat.
5. Uji ulang dengan test baru untuk acceptance yang sebelumnya kosong; jangan hanya mengandalkan 63 test lama.
6. P1 (AI chat, kalender tim, rekap) hanya setelah alur inti pilot stabil, sesuai PRD §13.
