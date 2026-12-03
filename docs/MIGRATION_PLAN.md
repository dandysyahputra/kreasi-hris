# Plan Migrasi Fitur HRIS

## Tujuan

Memindahkan fitur penting dari DSLabs HRIS ke Kreasi HRIS secara bertahap tanpa mengganti fondasi Laravel, melanggar batas modul, atau memperluas scope di luar kebutuhan pilot.

## Prinsip

- Satu paket fitur per tahap.
- Setiap tahap memiliki test dan bukti verifikasi sebelum lanjut.
- DSLabs menjadi acuan alur/UX, bukan template schema atau role system.
- Implementasi Kreasi menggunakan Livewire, Filament, Action, Contract, DTO, Event, dan Policy.
- Fitur P0 mendahului P1. P2 tidak masuk paket pilot.
- Lampiran dan data sensitif tetap dibatasi melalui Policy dan private disk.

## Tahap 1 — Lifecycle cuti end-to-end

1. Implementasi approve, reject, cancel, dan rejected reason.
2. Tambahkan immutable leave request decision/history.
3. Selesaikan resolusi approver dari `employees.approver_id`.
4. Tolak self-approval.
5. Jika approver kosong/nonaktif/sama pemohon, arahkan keputusan ke super admin.
6. Admin proxy wajib mencatat orang yang dihubungi dan kanal konfirmasi.
7. Post ledger `Usage` saat approve.
8. Post ledger `Reversal` saat approved dibatalkan.
9. Tambah notifikasi submit/approve/reject/cancel.

Testing: happy path, authorization, overlap, concurrency, reversal, dan admin proxy.

## Tahap 2 — Dashboard role-specific

Kembangkan Beranda Livewire berdasarkan role.

**Employee**

- Saldo cuti per jenis dan tahun.
- Jumlah pengajuan menunggu/disetujui.
- Lima pengajuan terbaru.
- Aksi cepat buat pengajuan.
- Draft hanya ditampilkan bila draft disetujui sebagai scope.

**Approver**

- Antrean pengajuan milik anak buah.
- Pemohon, jenis, tanggal, durasi, dan saldo cuti.
- Lima antrean tertua.
- Riwayat keputusan yang pernah dibuat.

**Admin/super admin**

- Total pending.
- Pending tanpa approver valid.
- Shortcut karyawan, kalender, saldo, laporan, dan audit.
- Ringkasan tidak menjadi mekanisme otorisasi; cek tetap dilakukan di server.

Gunakan DTO ringkas dan Actions yang ada. Hindari cross-module relationship/query lintas tabel.

## Tahap 3 — Daftar pengajuan

Lengkapi portal employee dan approver.

- Cari nomor pengajuan.
- Filter jenis, status, dan periode.
- Pagination server-side.
- Desktop table dan mobile card.
- Timeline status dan alasan penolakan.
- Detail hanya dapat dibuka oleh pemilik, approver berwenang, atau admin.
- Pembatalan pending dari pemilik.
- Loading, empty, dan error state.

Testing: filter, pagination, pemilik, approver, admin, dan forbidden access.

## Tahap 4 — Draft pengajuan

Tambahkan hanya setelah owner mengonfirmasi, karena PRD Kreasi saat ini langsung membuat `submitted`.

- Simpan, edit, dan hapus draft.
- Submit memberikan nomor resmi.
- Draft tidak memotong saldo.
- Validasi idempotency pada submit.
- Lampiran draft dibersihkan saat draft dibatalkan atau submit gagal.
- Tidak ada perubahan ledger sebelum submit/approve.

## Tahap 5 — Antrean approval

Lengkapi fungsi approver dan admin.

- Approver hanya melihat pengajuan yang ditugaskan.
- Admin melihat semua pending dan riwayat.
- Filter pengajuan tanpa approver valid.
- Reassign approver oleh admin dengan alasan.
- Approver lama dan baru dicatat.
- Admin tidak memutuskan pengajuan miliknya sendiri.
- Keputusan bersamaan aman lewat transaction dan conditional status update.

## Tahap 6 — Master hari libur

Tambah CRUD Filament.

- Tambah/edit/nonaktifkan hari libur.
- Mendukung libur nasional dan cuti bersama.
- Unik menurut tanggal dan nama.
- Sinkronisasi API hanya manual.
- Sinkronisasi tidak menimpa row buatan manual.
- Perubahan menulis audit log.
- Pengajuan lama tidak dihitung ulang.

Testing: CRUD policy, overlap input, workday calculation, audit, dan manual sync.

## Tahap 7 — Koreksi dan alokasi saldo

Wajibkan semua perubahan saldo melalui ledger.

- Hanya super admin dapat koreksi/alokasi.
- Wajib alasan koreksi.
- Wajib catatan “didiskusikan dengan atasan”.
- Mendukung accrual, usage, reversal, adjustment, dan expiry.
- Jangan edit angka saldo in-place.
- Tampilkan alokasi, adjustment, usage, reversal, dan saldo akhir.
- Tambahkan audit before/after.

Testing: role boundary, alasan, actor, duplicate entry, dan ledger immutability.

## Tahap 8 — Account security

Lengkapi autentikasi portal dengan pola Laravel.

- Password change.
- Forgot password/reset password.
- Logout.
- Admin reset password dan nonaktifkan akun.
- Akun nonaktif tidak dapat login.
- Karyawan hanya mengubah data pribadi yang diizinkan.
- Audit login gagal, reset, nonaktifkan, dan password change secara redacted.
- Forced password change ditunda sampai owner memutuskan.

## Tahap 9 — Loading, empty, dan error state

Standarkan perilaku UI portal dan admin.

- Loading saat Livewire/action berjalan.
- Empty state pada daftar, saldo, dan inbox.
- Error state untuk submit, approve, reject, document download, dan reset password.
- Pesan validasi dekat field.
- Cegah double-click dan pertahankan idempotency server.
- Mobile tanpa horizontal overflow.
- Target sentuh minimum 44px.
- Keyboard navigation, visible focus, dan label pembaca layar.

## Tahap 10 — Fitur unik dari DSLabs

Jalankan setelah core Kreasi stabil.

1. Izin terlambat berbasis kejadian.
2. Izin penuh hari/per jam dan lampiran.
3. Lembur.
4. Perubahan shift dan override.
5. Pembatalan approved dengan konfirmasi admin.
6. Kalender cuti tim.
7. Rekap bulanan dan export CSV.

Urutan P1 yang disarankan:

1. Izin terlambat.
2. Izin menikah, sakit, dan jenis lain yang disahkan.
3. Kalender cuti tim.
4. Rekap/CSV.
5. Lembur.
6. Perubahan shift.

## Tahap 11 — P1/P2

Status implementasi:

- P1 pengajuan lewat chat pre-fill tersedia sebagai provider lokal yang aman. Saran hanya mengisi form di Beranda dan form tidak disubmit tanpa konfirmasi karyawan.
- Provider eksternal belum dipilih. Contract dapat diganti tanpa mengubah Livewire atau aturan Leave.
- P2 REST API, push, WhatsApp, dan policy assistant ditunda sampai kebutuhan, provider, dan persetujuan data ditetapkan.

**P1**

- AI chat pre-fill.
- Kalender cuti tim.
- Rekap bulanan/export.

**P2**

- REST API untuk mobile.
- Push notification browser.
- WhatsApp.
- Policy assistant/RAG.
- Jenis pengajuan lain yang belum disahkan owner.

## Dampak file utama

### Kreasi app shell

- `app/Livewire/Beranda.php`
- `app/Livewire/ApprovalInbox.php`
- `app/Livewire/MyLeaveRequests.php`
- `app/Livewire/LeaveRequestDetail.php`
- `app/Livewire/LeaveRequestForm.php`
- `app/Livewire/Account.php`
- `app/Livewire/ForgotPassword.php`
- `app/Livewire/ResetPassword.php`
- `app/Filament/Resources/*`
- `app/Filament/Pages/CorrectLeaveBalance.php`

### Kreasi modules

- `modules/Leave/Actions/*`
- `modules/Leave/Approval/*`
- `modules/Leave/Models/LeaveRequestDecision.php`
- `modules/Leave/database/migrations/*`
- `modules/Notification/*`
- `modules/Document/*`
- `modules/Employee/*`
- `modules/Identity/*`

## Test dan verifikasi

Setiap tahap harus melewati `composer check`.

Coverage minimum:

- approval happy/failure/self-approval/admin proxy;
- ledger usage/reversal/concurrency/idempotency;
- dashboard per role;
- approver queue dan invalid approver;
- daftar/filter/pagination/authorization;
- draft submit/cancel jika scope disetujui;
- holiday CRUD/sync/audit;
- super-admin balance correction;
- password reset, logout, dan inactive account;
- mobile, keyboard, dan private document download smoke test.

## Keputusan owner yang masih terbuka

1. Apakah draft benar-benar dibutuhkan untuk pilot?
2. Apakah admin boleh memutuskan atas nama approver?
3. Email, push, dan polling mana yang wajib pada pilot?
4. Apakah Senin-Sabtu atau Minggu saja yang libur?
5. Urutan lembur, izin jam, dan perubahan shift?
6. Apakah export CSV masuk pilot?
7. Apakah forced password change masuk P0?

## Kriteria selesai pilot

- employee dapat submit, melihat, membatalkan, dan menerima status;
- approver/admin dapat memutuskan dengan ledger/audit konsisten;
- saldo tidak berubah langsung;
- role boundary tidak bergantung pada tombol UI;
- libur dan saldo dikelola melalui admin;
- notifikasi aplikasi dan email berfungsi;
- lampiran private aman;
- dashboard, inbox, daftar memiliki loading/empty/error state;
- mobile dan keyboard accessibility pass;
- deployment smoke test dan backup restore pass.
