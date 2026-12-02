# EMPLOYEE PORTAL IMPLEMENTATION PLAN

**Source:** `docs/planning/EMPLOYEE_PORTAL_PROMPTS.md`
**Phases:** P0 → P1 → P2 → P3 → P4 → P5 → P6
**Constraint:** Modular monolith — business logic only through module Contracts/DTOs/Events

---

## FASE P0 — Inventaris (tanpa kode)

**Tujuan:** Inventarisasi keberadaan logika domain, kontrak, action, dan komponen yang sudah ada. **TIDAK ADA kode baru.**

- [ ] Jalankan `php artisan route:list` — opisikan `/login`, `/admin`, guard, middleware, redirect, apakah employee bisa login ke `/pengajuan`
- [ ] Cek `User.role` dan `Filament canAccessPanel()` — bagaimana role-based access bekerja hari ini
- [ ] Untuk setiap kemampuan portal (a–j), apakah ada:
  - a. Submit request (+ dry-run/preview), list own requests, detail dengan history cancel, upload unduhan lampiran
  - b. Saldo: cuti tahunan, izin datang terlambat quota bulan, peringatan expiry
  - c. Inbox persetujuan: pending direct reports, approve, reject (alasan), delegasi
  - d. Team calendar data (who on leave/izin, type + dates only)
  - e. Daily attendance: check-in/out, today status, history, corrections, lokasi atau tidak, yang boleh edit
  - f. Notifications: list, unread count, mark read, polling
  - g. Akun: profile read-only, change password, logout, forgot/reset password
  - h. Dashboard ("Beranda"): latest requests, pending counts, today's status
  - i. PWA assets: manifest, service worker, icons, offline page (sudah ada?)
  - j. First-login flow: paksa ganti password untuk akun admin-created?
- [ ] Cek Livewire components/views yang sudah ada untuk direuse atau diganti
- [ ] Cetak `docs/PORTAL_INVENTORY.md` dan ringkasan chat — **hanya dokumen, tidak kode**

**Output P0:** `docs/PORTAL_INVENTORY.md` + daftar gap + task list P1–P6 per size (S/M/L) + QUESTION untuk owner.

---

## FASE P1 — Kerangka portal, login, dan akun

**Tujuan:** Membangun Livewire/Blade layout, auth, halaman akun.

- [ ] Layout mobile-first: top bar (nama app, placeholder bell, user menu), bottom navigation per P4
- [ ] Menu: Persetujuan hanya untuk approver; link "Panel Admin" untuk admin/super_admin; link "Portal Karyawan" ke Filament user menu
- [ ] /login (Indonesian): email + password, "ingat saya" optional, throttled dengan pesan lockout yg friendly, redirect by role setelah login, intended-URL support
- [ ] Inactive employees (is_active = false) tidak bisa login, pesan netral
- [ ] Logout (POST) — invalidate session
- [ ] /lupa-password & /reset-password/{token}: reuse Laravel password broker; response identik apakah email ada; emails antre; token expire per config; password rules reuse policy existing
- [ ] /admin access oleh role `employee` → redirect ke /login dengan pesan (bukan 403 kosong)
- [ ] /akun: profile read-only (name, email, tanggal masuk, atasan), change password (current password wajib, rules enforced), logout. Bukan edit name/email/approver sendirian.
- [ ] "/" mengirim tamu ke /login dan authenticated users per role (P1)

**Tests P1 (Livewire/feature):**
- login per role di /login, wrong password, throttling, inactive user blocked, logout, intended URL
- employee hitting /admin → /login; admin hitting /beranda works (P2)
- forgot/reset works for employee, admin and super_admin; no email enumeration
- /akun password change validates current password and policy
- navigasi show Persetujuan hanya untuk approvers

**Acceptance P1:** karyawan nyata bisa login di /login viewport 360px, change password, reset lupa password via email, logout; `composer check` lolos.

---

## FASE P2 — Pengajuan (form, daftar, detail, pembatalan)

**Tujuan:** Halaman form pengajuan, daftar, detail, cancel — semua logikanya melalui Contracts.

- [ ] /pengajuan/baru (form create):
  - Fields: leave type (hanya types karyawan boleh gunakan dari Contract), dates, reason, optional/required attachment per type, arrival time hanya untuk types yg butuh
  - Live preview menggunakan Leave dry-run Contract: working days (Mon-Sat minus holidays), balance after, quota remaining, rule violation plain Indonesia
  - Submit ke Action submit melalui Contract. Success: konfirmasi + halaman detail. Failure: simpan input + pesan di sisi field atau di atas
  - Attachment: upload validated ke private disk melalui Contract Document; tidak ada public URL

- [ ] /pengajuan (daftar pengajuan sendiri):
  - List newest first dengan badge status (Diajukan, Disetujui, Ditolak, Dibatalkan), type, dates, counted days
  - Filter by status and by year; pagination; empty state

- [ ] /pengajuan/{id} (detail):
  - Authorization melalui LeaveRequestPolicy yang sudah ada; user lain → halaman "tidak ditemukan" yg friendly
  - Show decision history (who, when, reason, marker "diproses admin atas nama atasan")
  - Attachment link melalui route authorized download
  - Siapa approver-nya
  - Cancel button mengikuti aturan cancel yang sudah ada; konfirmasi modal; pesan friendly saat cancel tidak diizinkan

- [ ] Tests (Livewire::test):
  - form show hanya types yang diizinkan; field late-arrival muncul hanya untuk type tsb; preview update; rule violations (balance, quota, overlap, tenure, notice, cutoff 12:00) tampilkan pesan Indonesia dan blok submit
  - submit sukses membuat request persis 1 dan approver dapat notifikasi
  - karyawan lihat hanya request-nya sendiri; membuka orang lain → not-found; approver/admin bisa view per policy
  - cancel rules: submitted OK; approved future OK; approved started blocked
  - attachment: invalid type/size rejected; disimpan privately

**Acceptance P2:** manual walkthrough di viewport phone: submit cuti tahunan dan izin datang terlambat, lihat keduanya di list, batal satu, lihat status dan balance update benar; `composer check` lolos.

---

## FASE P3 — Inbox persetujuan atasan dan delegasi

**Tujuan:** Fitur persetujuan hanya untuk user yang atasan atau delegate aktif.

- [ ] /persetujuan inbox:
  - Tab/filters: Menunggu (default), Sudah diputuskan
  - Cards dioptimalkan phone: nama requester, type, dates, counted days, reason, link attachment, hint ketersediaan team saat ini (jika Contract menyediakannya)
  - Approve: konfirmasi; Reject: modal dengan alasan wajib. Both call decision Actions melalui Contracts. Self-decision ban dipaksakan Action; UI sembunyikan/tampil non-aktif untuk request sendiri dan tampilkan pesan domain jika dicek

- [ ] A delegate lihat request dimal marked "atas nama <atasan>" dan decision dicatat sebagai delegated, mengikuti aturan delegasi yang sudah ada

- [ ] Approver tidak pernah lihat request orang yang bukan direct reports mereka (atau tidak delegated ke mereka)

- [ ] Halaman delegasi (di dalam /persetujuan atau /akun, sesuai fit): set delegate + rentang tanggal, revoke, lihat delegasi aktif dan pra. Gunakan Contract/Action delegasi yang sudah ada: tidak bisa delegate ke self, tidak ada loop, start <= end, delegate harus employee aktif. Jika P0 menemukan logika delegasi hanya di Filament, ekstrak dulu.

- [ ] Badge: pending count di bottom navigation, di-refresh oleh polling (wire:poll.30s)

- [ ] Tests (Livewire::test):
  - hanya approvers/delegates bisa buka /persetujuan; lain → redirect/403 friendly
  - approve kurangi balance melalui alur ledger yang sudah ada; reject butuh alasan
  - tidak bisa memutuskan request sendiri; tidak bisa lihat request non-reports
  - delegation: valid, self, loop, rentang tanggal pra, revoke; decision delegated dicatat
  - race: approve kedua yang sama tampil pesan "sudah diputuskan" friendly

**Acceptance P3:** approver approve dan reject dari viewport 360px; karyawan terima notifikasi; balance dan history benar; `composer check` lolos.

---

## FASE P4 — Beranda, notifikasi, dan saldo

**Tujuan:** Dashboard utama dan notifikasi untuk karyawan.

- [ ] /beranda:
  - Cards: saldo cuti tahunan, izin datang terlambat used/remaining this month, peringatan expiry yang sudah ada (data dari logic warning yang ada), 5 request terbaru, pending approvals count (hanya approvers), today's attendance status (hanya jika attendance ada), quick actions ("Ajukan cuti/izin", "Lihat kalender")
  - Semua datang dari Contracts; tidak ada query melawan tabel modul lain dari UI

- [ ] Notifications:
  - Bell di top bar dengan unread count, polling tiap 30 detik, dropdown item terbaru; /notifikasi list lengkap dengan mark one/all sebagai read dan link ke request terkait. Konten harus **tidak** ada reason/health text
  - Reuse Laravel database notifications dan class Notification module yang sudah ada; tidak buat tabel baru

- [ ] Tests:
  - dashboard tampilkan hanya data karyawan yang sign-in; card-only approver disembunyikan untuk lain; empty states
  - bell count update setelah notifikasi baru, mark-as-read works, link hanya ke halaman authorized; tidak ada notifikasi user lain yang terlihat

**Acceptance P4:** setelah submit dan approve request, bell dan Beranda reflekt dalam satu poll cycle; `composer check` lolos.

---

## FASE P5 — Kalender tim dan absensi

**Tujuan:** Team calendar dan attendance — build hanya yang domain sudah dukung; yang missing jadi QUESTION.

- [ ] /kalender:
  - Bulan view yang work di phone (fallback list per hari) menampilkan approved dan pending leave/izin tim karyawan (approver yang sama atau department yang sama, Contract yang sudah didefinisikan)
  - Privacy (P6): tampilkan nama person, leave type dan dates **HANYA**. **PERLUJUR** alasan, detail health, attachment atau balance. Item pending visual distict
  - Navigasi bulan; Minggu dan holiday ditandai

- [ ] /absensi (hanya jika domain attendance ada):
  - Today's status dengan tombol "Hadir" dan "Pulang" memanggil Contract attendance yang sudah ada; tampilkan server time (waktu display dari config app); handle double tap, sudah check-in/out, edge case tengah malam dengan pesan friendly
  - Monthly history list; tandai late arrivals dan link ke izin datang terlambat yang sudah diapprove jika domain dukung
  - Jika domain capture location: tampilkan teks consent/notice yang jelas sebelum use pertama dan **JANGKAN** menampilkan koordinat mentah untuk role yang tidak berwenang. Jika tidak capture location: **JANGKAN** menambahkan
  - Corrections tidak ada untuk karyawan (sisi admin saja)

- [ ] Tests:
  - calendar tampilkan hanya anggota tim yang tepat, tidak ada field sensitif di HTML yang terrender, penanda holiday/Sunday, navigasi bulan
  - attendance: check-in, check-out, upaya ganda, pesan flow luar waktu yang diizinkan, history tampil hanya data sendiri; otorisasi user lain record

**Acceptance P5:** karyawan lihat siapa yang libur minggu ini tanpa alasan ter-Expos; check-in/out work dari phone; `composer check` lolos.

---

## FASE P6 — PWA, kualitas mobile, dan QA akhir

**Tujuan:** Polish PWA dan QA akhir — tidak ada fitur baru.

- [ ] PWA (dari P8):
  - Verifikasi atau add: web manifest (name, short_name, icons, theme color, start_url /beranda, scope), service worker yang cache **HANYA** asset statis (build files, icons, fonts) dan offline page generic; **PERLUJUR** tidak cache authenticated HTML atau JSON
  - Pada logout, clear caches. Tambah test atau check manual terbukti halaman ter-autentikasi tidak disajikan dari cache setelah logout

- [ ] Mobile quality:
  - Test di 360x640 dan 768 width: tidak ada horizontal scroll, tap targets >= 44px, forms usable dengan keyboard on-screen, bottom nav sticky tidak menyembunyikan content, input date/time pakai native picker

- [ ] Accessibility basics: label pada inputs, focus visible, contraste cukup, status tidak dikonvey oleh warna saja (badge termasuk teks)

- [ ] Resilience:
  - Halaman 404/403/419/500 di portal dalam Bahasa Indonesia; handling session-expired (419) → /login dengan intended URL
  - Polling components berhenti error noisily saat session expired

- [ ] Final QA:
  - Tulis docs/PORTAL_QA.md: checklist manual per role (karyawan, approver, admin yg juga karyawan, super_admin) dengan steps verify setiap halaman portal, dan mark apa yang verified sendiri vs. apa butuh owner check di phone nyata
  - Tambah test Pest per route portal yang asserts: guest redirect to /login; role salah redirect/denied; role diizinkan mendapat 200
  - Update docs/ACCEPTANCE_MATRIX.md dengan portal acceptance rows (R-numbers untuk fitur portal) dan status jujur

- [ ] Acceptance: `composer check` lolos; docs/PORTAL_QA.md ada; route-level tests cover every portal route; daftar anything still unverified di perangkat nyata.

---

## POST-FASE — Audit & Deploy

- [ ] Setelah P6, jalankan **prompt audit** (read-only) lagi
- [ ] Lanjut ke **Fase H (deploy)**
- [ ] Terakhir **Fase I (AI chat)**

---

## Catatan Umum selama Implentasi

- **Satu sesi = satu fase.** Jika opencode kehabisan konteks di tengah fase, minta ringkasan status, mulai sesi baru, lanjut dari daftar tugas tersisa.
- **Admin juga karyawan** (keputusan P2). Admin/super_admin punya pengajuan sendiri, SOP melarang mereka memproses sendiri. Karena itu mereka harus bisa memakai portal.
- **Cross-module Contracts:** Semua logika bisnis hanya melalui Contracts/DTOs/Events — tidak query langsung tabel modul lain dari UI.
- **Privacy P6:** Hanya owner request, atasan request (atau delegate aktif), admin dan super_admin yang boleh lihat reason dan attachment. Tim calendar hanya show type + dates, tidak reason/health/attachment/balance.
- **P8 PWA:** Cache hanya asset statis. Pernah cache data ter-autentikasi diblokir.

---

## Files Output

- `docs/PORTAL_INVENTORY.md` — hasil P0 (dokumen hanya)
- `docs/PORTAL_QA.md` — hasil P6 (checklist manual + test Pest)
- `docs/ACCEPTANCE_MATRIX.md` — rows R-numbers untuk portal features dengan status jujur

---

**STATUS:** Rencana siap dieksekusi fase per-fase. Setiap fase harus `composer check` lolos sebelum ke fase selanjutnya. Mulai dari FASE P0 tanpa menulis code.