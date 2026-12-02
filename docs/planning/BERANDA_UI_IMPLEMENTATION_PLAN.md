# Beranda Portal Karyawan — Rencana Implementasi

Status: P0 selesai; P1 menunggu persetujuan owner  
Tanggal: 2026-12-02  
Ruang lingkup: landing publik, shell portal desktop/mobile, halaman `/beranda`, quick actions, test dan verifikasi  
Bukan scope: kalender, absensi, lembur, expiry warning baru, perubahan aturan cuti, package baru, commit

## 1. Ringkasan

Rencana ini membangun ulang tampilan portal karyawan agar desktop memakai sidebar dan topbar seperti referensi dslabs, sementara mobile tetap memakai pola bottom navigation yang ringan. Root `/` berubah menjadi landing publik dengan dua tombol masuk. Setelah login, employee diarahkan ke `/beranda`, sedangkan admin dan super_admin tetap diarahkan ke `/admin`.

Dokumen ini melengkapi `EMPLOYEE_PORTAL_IMPLEMENTATION_PLAN.md` dan `EMPLOYEE_PORTAL_PROMPTS.md`. Bagian yang secara sadar berubah dari dokumen lama:

| Topik | Dokumen lama | Rencana ini |
|---|---|---|
| Root `/` untuk guest | Redirect ke `/login` | Landing publik dengan dua CTA |
| Tujuan login employee | `/beranda` | Tetap `/beranda`; implementasi dan test saat ini masih `/pengajuan` |
| Shell desktop | Mobile-first, bottom nav | Sidebar + topbar desktop, bottom nav mobile |
| Isi Beranda | Termasuk attendance dan kalender jika domain ada | Hanya fitur yang domainnya sudah tersedia |
| Quick actions | Cuti/izin dan kalender | Memakai route yang sudah ada; kalender tidak dibuat |

Perubahan ini membutuhkan persetujuan owner karena bertentangan dengan test redirect yang sekarang ada.

## 2. Requirement Map

| ID | Requirement | Acceptance |
|---|---|---|
| R-UI-01 | Root `/` adalah landing publik | Guest mendapat 200 dan melihat dua tombol masuk |
| R-UI-02 | Dua jalur masuk | Tombol employee menuju `/login`; tombol admin menuju `/admin/login` |
| R-UI-03 | Dashboard employee | Employee yang login diarahkan ke `/beranda` |
| R-UI-04 | Shell desktop | Sidebar 256px + topbar + area konten, mengikuti struktur dslabs |
| R-UI-05 | Mobile berbeda dan tetap cepat | Topbar ringkas + bottom nav; tanpa drawer, tanpa library baru |
| R-UI-06 | Tiga quick action | Tiga kartu aksi memakai route yang benar-benar ada |
| R-UI-07 | Data pribadi | Beranda hanya menampilkan data employee yang sedang login |
| R-UI-08 | Navigasi role-aware | Persetujuan hanya untuk approver; panel admin hanya untuk admin |
| R-UI-09 | Notifikasi | Bell topbar memakai komponen yang sudah ada, satu instance, poll 30 detik |
| R-UI-10 | Regresi minimal | Route auth, pengajuan, persetujuan, akun, dan dokumen tetap bekerja |
| R-UI-11 | Kualitas | `composer check` dan build frontend lulus; tidak ada migration atau package baru |

## 3. Keputusan Yang Sudah Dikunci

- Layout desktop memakai Opsi A: sidebar kiri dan topbar.
- Layout mobile tidak memakai sidebar atau drawer; gunakan topbar ringkas dan bottom navigation.
- Root `/` adalah landing publik, bukan redirect langsung ke login.
- Employee setelah login menuju `/beranda`; admin dan super_admin menuju `/admin`.
- `/beranda` hanya untuk employee terautentikasi. Admin/super_admin yang membuka `/beranda` diarahkan ke `/admin` (keputusan P0).
- Tampilan memakai identitas portal yang ada: font Instrument Sans dan aksen indigo. Referensi dslabs dipakai untuk struktur dan hierarki, bukan untuk menyalin warna atau framework.
- Tidak menambah Composer package, NPM package, font eksternal, atau JavaScript framework.
- Tidak menampilkan data palsu. Kartu yang tidak punya sumber data tidak dibuat.
- Semua data Beranda berasal dari `Auth`, `EmployeeContract`, `LeaveRequestContract`, `LeaveBalanceContract`, `LeaveTypeContract`, atau notifikasi Laravel.
- Perubahan domain hanya berupa penambahan method Contract yang scoped ke employee; bukan query langsung dari shell ke tabel modul lain.
- Tidak ada migration dan tidak ada perubahan ledger, status, atau aturan cuti.

## 4. Kondisi Aktual Yang Menjadi Dasar

- `routes/web.php` saat ini belum memiliki route `/beranda`.
- Root `/` melakukan redirect: guest ke `/login`, employee ke `/pengajuan`, admin/super_admin ke `/admin`.
- `app/Models/User.php::redirectPath()` adalah sumber redirect setelah login.
- `resources/views/layouts/app.blade.php` adalah layout Livewire default `layouts::app`; isinya header sederhana, `max-w-5xl`, dan bottom navigation.
- Semua halaman Livewire, termasuk login, forgot password, dan reset password, memakai layout default tersebut kecuali diberi layout lain.
- `app/Livewire/PortalNavigation.php` menentukan visibilitas Persetujuan dan Panel Admin. Deteksi approver memindai `EmployeeContract::activeEmployees()`.
- `app/Livewire/NotificationBell.php` sudah ada, memakai `wire:poll.30s`, dan mengambil maksimal 8 notifikasi.
- `app/Actions/GetLeaveDashboardSummary.php` sudah ada, tetapi menghitung `LeaveRequestContract::countsByStatus()` secara global dan dipakai widget Filament berlabel “Seluruh karyawan”. Action ini **tidak boleh** dipakai langsung untuk Beranda employee.
- `LeaveDashboardSummary` adalah DTO global: total submitted, waiting, approved, rejected, dan saldo cuti user yang login. Bentuk ini tidak cukup untuk dashboard pribadi.
- `LeaveRequestContract::forEmployee()` mengambil seluruh request employee lalu memanggil `toData()` per baris. `toData()` melakukan lookup employee dan leave type per baris, sehingga berisiko N+1 dan payload besar.
- `LeaveBalancePanel` sudah menyediakan pola saldo cuti tahunan dan kuota izin datang terlambat bulan ini. Logikanya bisa dijadikan acuan, tetapi markup-nya masih berupa satu aside sederhana.
- `EmployeeData` belum memiliki department atau job title. Hero Beranda tidak boleh menampilkan field yang tidak ada.
- `RequestStatus` sudah memiliki label Indonesia: Draf, Diajukan, Disetujui, Ditolak, Dibatalkan.
- `tests/Feature/Identity/PortalAuthTest.php` dan `tests/Feature/ExampleTest.php` masih mengunci perilaku root dan redirect lama.
- Livewire 4 menolak DTO sebagai public property. Data dashboard harus dikirim sebagai scalar/array atau diakses lewat computed property, bukan disimpan sebagai public DTO.

## 5. Target UX

### 5.1 Landing publik `/`

Desktop:

- Header ringan dengan nama “HRIS Kreasi”.
- Hero singkat: penjelasan bahwa portal dipakai untuk pengajuan dan persetujuan karyawan.
- Dua kartu CTA besar:
  - “Masuk Portal Karyawan” menuju `/login`.
  - “Masuk Panel Admin” menuju `/admin/login`.
- Tidak ada form login langsung di landing.
- Tidak ada tautan registrasi.

Mobile:

- CTA disusun vertikal, tetap terlihat tanpa scroll horizontal.
- Tombol memiliki target sentuh minimal 44px.
- Fokus keyboard terlihat jelas.

Perilaku:

- Guest melihat landing.
- User yang sudah login dan membuka `/` diarahkan sesuai role.
- Landing adalah Blade statis; tidak membutuhkan Livewire.

### 5.2 Shell desktop

- Sidebar kiri tetap, lebar 256px, tinggi penuh.
- Brand di atas sidebar.
- Menu: Beranda, Ajukan, Riwayat, Persetujuan (kondisional), Panel Admin (kondisional), Akun.
- Item aktif memakai `aria-current="page"` dan state visual yang jelas.
- User card di bawah sidebar: nama, role, tautan Akun, form logout.
- Topbar: brand pada mobile, bell notifikasi, nama user/avatar, dan akses cepat ke Akun.
- Konten utama memakai lebar maksimum yang nyaman untuk dashboard, bukan `max-w-5xl` untuk semua halaman.
- Di layar besar, sidebar tidak ikut ter-scroll bersama konten.

### 5.3 Shell mobile

- Topbar ringkas 56–64px: brand, bell, avatar.
- Bottom navigation tetap: Beranda, Ajukan, Riwayat, Persetujuan (jika approver), Akun.
- Panel Admin tidak ditambahkan ke bottom nav portal; admin/super_admin diarahkan ke `/admin` sebelum memakai Beranda.
- Bottom nav memakai ikon inline SVG dan label pendek; tidak memakai library ikon.
- Konten memiliki padding bawah agar tidak tertutup bottom nav.
- Tidak ada sidebar yang tersembunyi di DOM sebagai drawer.

### 5.4 Halaman `/beranda`

Urutan konten:

1. Sapaan dan ringkasan singkat: nama employee dan tanggal hari ini.
2. Kartu metrik:
   - Saldo Cuti Tahunan.
   - Izin Datang Terlambat bulan ini (jika tipe aktif tersedia).
   - Pengajuan Saya yang Menunggu.
   - Persetujuan Menunggu, hanya untuk approver; rilis pertama berupa tautan ke `/persetujuan` tanpa angka (keputusan P0).
3. Tiga quick action:
   - “Ajukan Cuti” menuju `/pengajuan/baru`.
   - “Ajukan Izin/Sakit” menuju `/pengajuan/baru`.
   - “Riwayat Pengajuan” menuju `/pengajuan/saya`.
4. Lima pengajuan terbaru milik sendiri:
   - Desktop: tabel ringkas.
   - Mobile: daftar kartu bertumpuk.
   - Kolom: jenis, tanggal, jumlah hari, status, tautan detail.
   - Tidak menampilkan alasan, lampiran, atau data kesehatan di daftar.
5. Empty state:
   - Belum ada pengajuan.
   - Profil employee tidak ditemukan.
   - Tidak ada antrean persetujuan.

Quick action tidak boleh menampilkan “Lembur”, “Kalender”, atau fitur lain yang belum ada route/domain-nya. Keputusan P0: tiga kartu adalah Ajukan Cuti, Ajukan Izin/Sakit, dan Riwayat Pengajuan; tanpa prefill jenis cuti. Jangan membuat route baru per jenis.

### 5.5 Navigasi dan role

| Menu | Employee | Approver | Admin/Super Admin |
|---|---|---|---|
| Beranda | Ya | Ya | Tidak; redirect ke `/admin` |
| Ajukan | Ya | Ya | Ya |
| Riwayat | Ya | Ya | Ya |
| Persetujuan | Tidak | Ya | Ya |
| Panel Admin | Tidak | Tidak | Ya |
| Akun | Ya | Ya | Ya |

## 6. Arsitektur Dan Boundary

### 6.1 Route yang diusulkan

| Method | Path | Name | Middleware | Perilaku |
|---|---|---|---|---|
| GET | `/` | `home` | public | Landing untuk guest; redirect role untuk user login |
| GET | `/beranda` | `portal.dashboard` | auth | Dashboard pribadi; admin/super_admin redirect ke `/admin` |
| GET | `/login` | `login` | guest | Tetap |
| GET | `/admin/login` | `filament.admin.auth.login` | Filament | Tetap |
| GET | `/pengajuan/baru` | `leave-requests.form` | auth | Tetap |
| GET | `/pengajuan/saya` | `leave-requests.index` | auth | Tetap |

`User::redirectPath()` diubah agar employee menuju `route('portal.dashboard')`. Admin dan super_admin tetap menuju `/admin`. Redirect `intended` pada login harus tetap dipertahankan.

### 6.2 Layout

| File | Peran |
|---|---|
| `resources/views/layouts/app.blade.php` | Shell portal terautentikasi: sidebar desktop, topbar, konten, bottom nav mobile |
| `resources/views/layouts/guest.blade.php` | Layout baru untuk landing, login, forgot password, reset password |
| `resources/views/livewire/portal-navigation.blade.php` | Satu sumber navigasi untuk sidebar desktop dan bottom nav mobile |
| `resources/views/livewire/login.blade.php` | Tetap, tetapi memakai layout guest |
| `resources/views/livewire/forgot-password.blade.php` | Tetap, tetapi memakai layout guest |
| `resources/views/livewire/reset-password.blade.php` | Tetap, tetapi memakai layout guest |

Komponen Livewire auth perlu diberi layout guest secara eksplisit. Syntax `#[Layout('layouts::guest')]` sudah diverifikasi untuk Livewire 4 full-page component. Jangan mengandalkan kondisi `auth()->check()` di dalam layout untuk memilih shell karena itu mencampur dua tanggung jawab dan menyulitkan test.

### 6.3 Sumber data Beranda

| Data | Sumber | Catatan |
|---|---|---|
| Nama employee | `EmployeeContract::findByUserId()` | Nullable; tampilkan empty state jika tidak ada |
| Saldo cuti tahunan | `LeaveBalanceContract::annualBalanceFor()` | Reuse logika `LeaveBalancePanel` |
| Kuota izin datang terlambat | `LeaveTypeContract::findByCode('LATE_ARRIVAL')` + `LeaveRequestContract::monthlyQuotaFor()` | Sembunyikan kartu jika tipe tidak aktif |
| Count pengajuan sendiri | Contract baru `countsByStatusForEmployee()` | Bukan `countsByStatus()` global |
| Lima pengajuan terbaru | Contract baru `recentForEmployee()` | Batasi query dan mapping |
| Tautan Persetujuan | Route `approvals.inbox` | Tanpa angka pada rilis pertama; jangan panggil `pendingDirectReports()` untuk count |
| Notifikasi | `NotificationBell` | Satu instance, polling 30 detik |
| Role dan akses admin | `UserRole` + `User::canAccessPanel()` | Sama seperti navigasi sekarang |

### 6.4 Penambahan public API modul Leave

Penambahan berikut dilakukan di modul Leave, bukan query dari `app/` ke tabel Leave:

| Method | Tujuan | Test |
|---|---|---|
| `countsByStatusForEmployee(int $employeeId): LeaveRequestCounts` | Count status milik satu employee | Isolasi employee A/B; draft tidak dihitung |
| `recentForEmployee(int $employeeId, int $limit = 5): array` | Lima request terbaru | Urutan, limit, hanya milik employee |
| `pendingDirectReportsCount()` atau pengganti yang setara | Opsional; hanya jika count dari `pendingDirectReports()` terlalu berat | Query budget dan perilaku approver |

`countsByStatusForEmployee()` tidak boleh mengubah `countsByStatus()` global karena widget Filament masih memakai data seluruh karyawan.

`recentForEmployee()` harus menghindari pemanggilan `EmployeeContract::findById()` per baris untuk dashboard pribadi. Nama employee tidak dibutuhkan pada daftar milik sendiri. Nama leave type dapat diselesaikan dari satu lookup tipe aktif atau mapping batch. Jangan memakai `forEmployee()` lalu `array_slice()` karena itu tetap memuat seluruh riwayat.

### 6.5 Action dan komponen

- Buat action baru di `app/Actions/GetEmployeeDashboardSummary.php` untuk ringkasan pribadi. Jangan mengubah `GetLeaveDashboardSummary`.
- Buat komponen `app/Livewire/Beranda.php` dan view `resources/views/livewire/beranda.blade.php`.
- Action mengembalikan DTO di `app/DTOs/EmployeeDashboardSummary.php` atau nilai scalar/array. DTO tidak boleh menjadi public property Livewire.
- Action/komponen memakai employee yang berasal dari `Auth`, bukan input `employeeId` dari browser.
- Jangan memakai `LeaveBalancePanel` sebagai komponen Livewire bersarang jika itu menambah request atau query ganda. Reuse logika dan tampilan kartunya di Beranda; ekstrak hanya jika benar-benar mengurangi duplikasi.

## 7. Rencana Implementasi Bertahap

### P0 — Baseline dan keputusan (selesai)

Tujuan: memastikan rencana tidak bertabrakan dengan kode dan dokumen lama.

Aktivitas:

- [x] Konfirmasi route `/beranda` dengan nama `portal.dashboard`, tiga quick action, dan redirect admin.
- [x] Jalankan `php artisan route:list` dan catat route yang ada; route Livewire terlihat dengan `--only-vendor`.
- [x] Catat baseline query data-layer: global summary 5 query, `forEmployee()` 4 query untuk satu request, saldo tahunan 2 query.
- [x] Verifikasi sintaks layout Livewire 4: `#[Layout]` berlaku untuk full-page component dan default layout tetap `layouts::app`.
- [x] Konfirmasi admin/super_admin yang membuka `/beranda` diarahkan ke `/admin`.

Acceptance:

- Keputusan P0 sudah dijawab dan dicatat di `P0_BASELINE_REPORT.md`.
- Tidak ada perubahan kode pada fase ini.

### P1 — Data pribadi dan Contract

Tujuan: menyediakan data Beranda yang scoped dan teruji sebelum UI dibangun.

File utama:

- `modules/Leave/Contracts/LeaveRequestContract.php`
- `modules/Leave/Actions/LeaveRequestService.php`
- `modules/Leave/Actions/LeaveRequestRepository.php`
- `modules/Leave/DTOs/LeaveRequestCounts.php` (jika perlu penyesuaian)
- `app/Actions/GetEmployeeDashboardSummary.php` (baru)
- `app/DTOs/EmployeeDashboardSummary.php` (baru, jika dipakai)
- `tests/Feature/GetEmployeeDashboardSummaryTest.php` (baru)
- `tests/Feature/Leave/ScopedLeaveRequestSummaryTest.php` (baru)

Langkah:

- Tambahkan `countsByStatusForEmployee()` dengan query `where employee_id`.
- Tambahkan `recentForEmployee()` dengan limit dan mapping tanpa N+1 employee.
- Tambahkan test isolasi employee: data employee B tidak boleh muncul pada hasil employee A.
- Pastikan `GetLeaveDashboardSummaryTest` dan widget Filament tetap lulus tanpa perubahan perilaku.
- Jangan menambahkan count persetujuan; keputusan P0 adalah tautan tanpa angka pada rilis pertama.

Acceptance:

- Contract baru lulus test.
- Tidak ada query lintas modul baru dari `app/`.
- Action global tidak berubah.

### P2 — Landing, auth, dan redirect

File utama:

- `routes/web.php`
- `app/Models/User.php`
- `app/Livewire/Login.php`
- `app/Livewire/ForgotPassword.php`
- `app/Livewire/ResetPassword.php`
- `resources/views/landing.blade.php` (baru)
- `resources/views/layouts/guest.blade.php` (baru)
- `tests/Feature/Identity/PortalAuthTest.php`
- `tests/Feature/ExampleTest.php`

Langkah:

- Ganti perilaku guest di `/` menjadi landing.
- Pertahankan redirect role untuk user yang sudah login.
- Ubah redirect employee menjadi `route('portal.dashboard')`; admin/super_admin tetap ke `/admin`.
- Tambahkan layout guest untuk halaman auth.
- Pertahankan `redirect()->intended()`.
- Perbarui test root, login employee, admin/super_admin, intended URL, dan guest.
- Tambahkan test bahwa landing tidak menampilkan form login dan tidak memiliki registrasi.

Acceptance:

- Guest membuka `/` mendapat 200 dan melihat dua CTA.
- Employee login menuju `/beranda`.
- Admin/super_admin login menuju `/admin`.
- Intended URL tetap bekerja.
- Semua halaman auth tetap 200 dan tidak menampilkan sidebar.

### P3 — Shell portal

File utama:

- `resources/views/layouts/app.blade.php`
- `resources/views/livewire/portal-navigation.blade.php`
- `app/Livewire/PortalNavigation.php`
- `app/Livewire/NotificationBell.php` (hanya integrasi)
- `resources/views/livewire/notification-bell.blade.php` (hanya integrasi)
- `tests/Feature/Identity/PortalNavigationTest.php`

Langkah:

- Ubah layout menjadi shell sidebar desktop + topbar + konten + bottom nav mobile.
- Jadikan `PortalNavigation` satu sumber daftar menu untuk desktop dan mobile.
- Integrasikan bell sekali di topbar; hapus tombol notifikasi placeholder.
- Pastikan item aktif, `aria-current`, fokus, dan logout berfungsi.
- Jangan menambahkan JavaScript drawer.
- Tambahkan smoke test untuk semua halaman portal yang memakai layout.

Acceptance:

- Desktop menampilkan sidebar; mobile tidak.
- Bottom nav hanya mobile.
- Tidak ada item ganda yang terbaca screen reader pada breakpoint yang sama.
- Bell tetap poll 30 detik dan tidak diduplikasi.

### P4 — Beranda

File utama:

- `app/Livewire/Beranda.php` (baru)
- `resources/views/livewire/beranda.blade.php` (baru)
- `app/Actions/GetEmployeeDashboardSummary.php`
- `app/DTOs/EmployeeDashboardSummary.php`
- `tests/Feature/Portal/BerandaTest.php` (baru)

Langkah:

- Bangun hero, kartu metrik, quick actions, dan lima pengajuan terbaru.
- Tampilkan Persetujuan hanya untuk approver sebagai tautan tanpa angka; admin/super_admin sudah dialihkan ke `/admin` sebelum halaman ini dirender.
- Tampilkan empty state untuk employee tanpa profil dan tanpa pengajuan.
- Jangan menampilkan alasan/lampiran pada daftar.
- Gunakan status badge dari `RequestStatus`.
- Pastikan quick action menuju route yang ada.
- Tambahkan test isolasi data, empty state, visibilitas menu, dan tautan.

Acceptance:

- Beranda employee hanya menampilkan data miliknya.
- Saldo dan kuota datang dari Contract.
- Dashboard tidak memakai `countsByStatus()` global.
- Tautan detail hanya untuk request milik sendiri atau sesuai izin Policy.

### P5 — Performa, aksesibilitas, dan verifikasi

Aktivitas:

- Ukur query Beranda: target tidak ada query per baris riwayat; daftar dibatasi lima.
- Uji viewport 360x800, 390x844, 768x1024, 1280x800, 1440x900.
- Pastikan tidak ada horizontal scroll, layout shift besar, atau konten tertutup bottom nav.
- Uji keyboard: skip link, fokus sidebar/topbar/bottom nav, Escape pada dropdown notifikasi.
- Uji kontras label status dan tombol.
- Jalankan `composer check`.
- Jalankan `npm run build`.
- Smoke test route: `/`, `/login`, `/forgot-password`, `/reset-password/{token}`, `/beranda`, `/pengajuan`, `/pengajuan/saya`, `/pengajuan/baru`, `/persetujuan`, `/akun`, `/admin/login`.

Acceptance:

- Semua test baru dan lama lulus.
- Build frontend lulus.
- Tidak ada migration dan package baru.
- Tidak ada regresi pada route lama.

## 8. Test Matrix

| Area | Test |
|---|---|
| Landing | Guest 200; dua CTA; tanpa form login; tanpa registrasi |
| Redirect | Guest `/` tidak redirect; employee `/beranda`; admin `/admin`; intended URL |
| Auth | Login employee/admin; password reset; akun |
| Data | Employee A tidak melihat count/request employee B |
| Dashboard | Saldo, kuota terlambat, recent 5, empty state |
| Navigasi | Approver melihat Persetujuan; employee biasa tidak; admin melihat Panel Admin |
| Layout | Auth pages tanpa sidebar; portal pages memakai shell |
| Notifikasi | Unread count, mark as read, tidak ada data user lain |
| Performa | Recent list tidak memakai `forEmployee()` penuh; query budget dicatat |
| Regresi | Semua route portal lama tetap 200 atau redirect sesuai aturan |

Perintah verifikasi:

```bash
composer test -- --filter=Beranda
composer test -- --filter=LeaveRequest
composer test -- --filter=Identity
composer check
npm run build
```

## 9. Acceptance Criteria

- `/` adalah landing publik dengan dua tombol masuk yang benar.
- Employee login diarahkan ke `/beranda`; admin/super_admin ke `/admin`.
- Admin/super_admin yang membuka `/beranda` dialihkan ke `/admin`.
- `/beranda` hanya menampilkan data employee yang sedang login.
- Desktop memakai sidebar 256px + topbar; mobile memakai topbar + bottom nav.
- Tidak ada paket, font eksternal, drawer, atau JavaScript framework baru.
- Tiga quick action mengarah ke route yang ada dan tidak menawarkan fitur fiktif.
- Notifikasi tetap memakai implementasi Laravel yang ada dan poll 30 detik.
- Semua test, `composer check`, dan build frontend lulus.
- Tidak ada migration, perubahan ledger, atau perubahan aturan domain.

## 10. Keputusan P0 Yang Sudah Dikunci

| Topik | Keputusan |
|---|---|
| Admin/super_admin membuka `/beranda` | Redirect ke `/admin` |
| Tiga quick action | Ajukan Cuti, Ajukan Izin/Sakit, Riwayat Pengajuan |
| Prefill jenis cuti | Tidak; form generik |
| Kartu Persetujuan Menunggu | Tautan tanpa angka |
| Warna brand | Indigo portal |
| Nama route dashboard | `portal.dashboard` dengan path `/beranda` |

Jika implementasi membutuhkan perubahan pada keputusan ini, boundary modul, atau fitur domain baru, implementasi harus berhenti dan meminta keputusan owner.

## 11. Rollout Dan Rollback

- Tidak ada migration; deployment hanya kode dan build asset.
- Route lama `/pengajuan` tetap tersedia, sehingga fallback redirect masih mungkin jika `/beranda` bermasalah.
- Tidak perlu feature flag untuk rilis pertama.
- Rollback: kembalikan perubahan route, layout, dan redirect; hapus view/action baru; jalankan `composer check`.
- Jangan menghapus atau menulis ulang riwayat pengajuan, ledger, atau audit log.
- Jangan commit sebelum owner meminta.
