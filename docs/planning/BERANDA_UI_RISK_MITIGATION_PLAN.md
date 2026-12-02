# Beranda Portal Karyawan — Rencana Mitigasi Risiko

Status: P0 selesai; keputusan owner tercatat  
Tanggal: 2026-12-02  
Terkait: `docs/planning/BERANDA_UI_IMPLEMENTATION_PLAN.md`  
Ruang lingkup: risiko data, performa, redirect, layout, mobile, dan regresi

## 1. Prinsip Mitigasi

- Data pribadi harus dihitung dari employee yang sedang login, bukan dari data global.
- Shell tidak boleh melakukan query ke tabel modul lain; gunakan Contract.
- Perubahan UI tidak boleh memperlambat halaman portal yang sudah ada.
- Layout guest dan layout portal harus dipisahkan agar sidebar tidak muncul di halaman login.
- Setiap risiko tinggi harus punya test atau bukti verifikasi sebelum rilis.
- Jika perbaikan risiko membutuhkan perubahan domain atau package baru, hentikan pekerjaan dan minta keputusan owner.

## 2. Ringkasan Risiko

| ID | Risiko | Dampak | Kemungkinan | Prioritas |
|---|---|---|---|---|
| R-01 | Beranda memakai count global dan membocorkan agregat seluruh karyawan | Tinggi | Tinggi | P0 |
| R-02 | Query Beranda memuat seluruh riwayat dan N+1 per request | Tinggi | Tinggi | P0 |
| R-03 | Refactor layout membuat sidebar muncul di login/reset password | Tinggi | Sedang | P0 |
| R-04 | Redirect `/` dan login berubah tetapi test lama tidak diperbarui | Tinggi | Tinggi | P0 |
| R-05 | Deteksi approver dan count persetujuan memicu query berulang/berat | Sedang | Tinggi | P1 |
| R-06 | Bell notifikasi terpasang ganda atau membocorkan isi sensitif | Sedang | Sedang | P1 |
| R-07 | Quick action mengarah ke fitur yang tidak ada | Sedang | Sedang | P1 |
| R-08 | Bottom nav terlalu padat di layar 360px | Sedang | Sedang | P1 |
| R-09 | Admin/super_admin mencoba membuka Beranda | Sedang | Sedang | P1 |
| R-10 | Data employee lain terlihat karena parameter dari browser | Tinggi | Rendah | P0 |
| R-11 | Worktree kotor menyebabkan perubahan lama tertimpa | Sedang | Tinggi | P1 |
| R-12 | Tampilan menyimpang dari referensi atau menambah beban aset | Rendah | Sedang | P2 |
| R-13 | Fitur attendance/kalender/expiry dipaksakan tanpa domain | Sedang | Sedang | P1 |
| R-14 | Action dashboard Filament berubah perilaku | Sedang | Sedang | P1 |
| R-15 | Penambahan Contract melanggar architecture test | Sedang | Rendah | P1 |

## 3. Detail Risiko Dan Perbaikan

### R-01 — Count global bocor ke Beranda

Bukti:

- `app/Actions/GetLeaveDashboardSummary.php` memakai `LeaveRequestContract::countsByStatus()`.
- `LeaveRequestRepository::countsByStatus()` mengagregasi seluruh tabel tanpa filter employee.
- Widget Filament `LeaveRequestSummaryWidget` memang berlabel “Seluruh karyawan”.

Dampak:

- Employee dapat melihat jumlah pengajuan seluruh perusahaan, bukan miliknya.
- Test isolasi data akan gagal.
- Jika data dianggap sensitif, ini pelanggaran privasi.

Mitigasi:

- Jangan memakai `GetLeaveDashboardSummary` untuk `/beranda`.
- Tambahkan `countsByStatusForEmployee(int $employeeId): LeaveRequestCounts` di Contract Leave.
- Implementasi repository memakai filter `employee_id`.
- Buat action terpisah `GetEmployeeDashboardSummary`; pertahankan action global untuk Filament.
- Tambahkan test employee A vs employee B.

Verifikasi:

- Test count employee A tidak berubah saat request employee B dibuat.
- Test widget Filament lama tetap lulus.
- Code review memastikan tidak ada `countsByStatus()` global di komponen Beranda.

### R-02 — Query Beranda terlalu berat

Bukti:

- `LeaveRequestContract::forEmployee()` memanggil `requestsForEmployee()` yang mengambil seluruh request.
- `LeaveRequestRepository::toData()` memanggil `EmployeeContract::findById()` dan `LeaveTypeContract::findActiveById()` untuk setiap baris.
- Dashboard hanya membutuhkan lima request terbaru.

Dampak:

- Waktu render meningkat seiring riwayat employee.
- Jumlah query tumbuh dua kali jumlah request.
- Mobile terasa lambat meskipun tampilan CSS ringan.

Mitigasi:

- Tambahkan `recentForEmployee(int $employeeId, int $limit = 5)` di Contract Leave.
- Batasi query dengan `limit` di database.
- Untuk daftar milik sendiri, jangan lookup employee per baris; nama employee tidak diperlukan.
- Resolve nama leave type dari satu lookup/batch, bukan per baris.
- Jangan memakai `forEmployee()` lalu `array_slice()`.
- Catat query count Beranda sebelum dan sesudah; target tidak ada query per baris riwayat.
- Jika target tidak tercapai, hentikan rilis Beranda dan buat task optimasi terpisah.

Verifikasi:

- Test memastikan hanya lima hasil dan urut terbaru.
- Query log menunjukkan jumlah query konstan saat riwayat bertambah.
- Tidak ada akses `LeaveRequest` model dari `app/Livewire/Beranda.php`.

### R-03 — Layout auth ikut memakai sidebar

Bukti:

- Livewire default layout adalah `layouts::app`.
- `Login`, `ForgotPassword`, dan `ResetPassword` adalah komponen full-page Livewire.
- `layouts/app.blade.php` saat ini merender header dan bottom navigation untuk semua halaman.

Dampak:

- Halaman login bisa menampilkan sidebar, bottom nav, atau tautan yang seharusnya hanya untuk user login.
- Tampilan membingungkan dan berpotensi membocorkan struktur navigasi.

Mitigasi:

- Pertahankan `layouts/app.blade.php` sebagai shell portal terautentikasi.
- Buat `layouts/guest.blade.php` untuk landing dan halaman auth.
- Pasang layout guest secara eksplisit pada komponen auth.
- Verifikasi sintaks layout Livewire 4 sebelum implementasi.
- Jangan memakai kondisi `auth()->check()` sebagai pengganti pemisahan layout.

Verifikasi:

- Test render `/login`, `/forgot-password`, `/reset-password/{token}` memastikan tidak ada sidebar, bottom nav, atau tombol logout.
- Test render `/beranda` dan `/pengajuan` memastikan shell tampil.
- Smoke test semua route portal.

### R-04 — Redirect dan test lama bertabrakan

Bukti:

- `PortalAuthTest` mengharapkan guest `/` redirect ke login dan employee `/` redirect ke `/pengajuan`.
- `ExampleTest` juga menguji root guest.
- Dokumen P1/P3 sudah menyebut employee menuju `/beranda`.
- User meminta `/` menjadi landing publik.

Dampak:

- Test suite gagal setelah perubahan route.
- Perilaku login bisa berbeda antara test, dokumen, dan UI.
- Intended URL bisa rusak.

Mitigasi:

- Tetapkan matrix redirect sebelum coding:
  - Guest `/` → landing 200.
  - Employee login → `/beranda`.
  - Admin/super_admin login → `/admin`.
  - Employee yang membuka `/admin` → `/login` dengan pesan.
  - Admin yang membuka `/beranda` → redirect ke `/admin` (keputusan P0).
- Ubah `User::redirectPath()` dan test secara bersamaan.
- Pertahankan `redirect()->intended()`.
- Perbarui `PortalAuthTest` dan `ExampleTest`, bukan menghapus test.
- Tambahkan test intended URL.

Verifikasi:

- Semua test redirect lulus.
- Test login employee, admin, super_admin lulus.
- Test guest landing dan authenticated redirect lulus.

### R-05 — Deteksi approver dan count persetujuan berat

Bukti:

- `PortalNavigation::mount()` memanggil `EmployeeContract::activeEmployees()` dan memindai seluruh employee untuk mencari `approverId`.
- `pendingDirectReports()` memuat semua request submitted milik bawahan lalu memetakan DTO.
- Jika Beranda juga menghitung persetujuan, query dapat berulang pada satu request.

Dampak:

- Halaman portal memperlambat seiring jumlah employee.
- Query yang sama dijalankan oleh navigasi dan dashboard.
- Count bisa berbeda antara nav dan kartu jika sumbernya berbeda.

Mitigasi:

- Gunakan satu sumber visibilitas Persetujuan; jangan menghitung ulang di layout dan halaman.
- Keputusan P0: rilis pertama hanya menampilkan tautan Persetujuan tanpa angka; jangan panggil `pendingDirectReports()` untuk count.
- Jika angka diperlukan nanti, ukur `pendingDirectReports()` terlebih dahulu.
- Jika query berat, buat method count khusus di modul Leave dan/atau method `hasDirectReports` di EmployeeContract.
- Jangan menambahkan query langsung ke tabel `employees` dari `app/` atau dari Beranda.
- Jangan mengubah `pendingDirectReports()` tanpa test regresi Approval Inbox.

Verifikasi:

- Beranda tidak memanggil count persetujuan pada rilis pertama.
- Tautan Persetujuan hanya tampil untuk approver.
- Test approver/non-approver lulus.

### R-06 — Bell notifikasi ganda atau sensitif

Bukti:

- `NotificationBell` memakai `wire:poll.30s`, mengambil unread count dan maksimal 8 notifikasi.
- Layout sekarang hanya memiliki tombol notifikasi placeholder.

Dampak:

- Dua instance bell berarti dua polling dan query ganda.
- Isi notifikasi yang salah dapat menampilkan alasan/health data.
- Notifikasi user lain tidak boleh terlihat.

Mitigasi:

- Integrasikan satu `livewire:notification-bell` di topbar.
- Hapus tombol placeholder dari layout.
- Pertahankan query yang sudah ada dan batas 8 item.
- Pastikan konten notifikasi tidak memuat alasan medis atau lampiran.
- Jangan menambahkan delivery log atau tabel baru.

Verifikasi:

- Hanya satu request polling terlihat di network.
- Test unread count dan mark-as-read lulus.
- Test isolasi user lulus.

### R-07 — Quick action fiktif

Bukti:

- Tidak ada route khusus cuti, izin, lembur, atau kalender.
- Form pengajuan menggunakan satu route generik.
- Domain lembur dan attendance belum tersedia.

Dampak:

- Tombol tidak berfungsi atau menuju 404.
- Ekspektasi fitur yang tidak ada.
- Scope melebar ke modul baru.

Mitigasi:

- Gunakan tiga aksi yang route-nya sudah ada:
  - Ajukan Cuti → `/pengajuan/baru`.
  - Ajukan Izin/Sakit → `/pengajuan/baru`.
  - Riwayat Pengajuan → `/pengajuan/saya`.
- Jangan menampilkan Lembur, Kalender, atau Slip Gaji.
- Keputusan P0: tanpa prefill jenis; semua kartu membuka form/halaman generik.
- Jika owner ingin aksi lain, buat requirement dan domain terpisah.

Verifikasi:

- Setiap kartu memiliki `href` yang menghasilkan 200 untuk user login.
- Tidak ada tombol tanpa handler.
- Test route quick action lulus.

### R-08 — Bottom nav terlalu padat

Bukti:

- Bottom nav saat ini memiliki sampai lima item: Ajukan, Riwayat, Persetujuan, Panel Admin, Akun.
- Penambahan Beranda membuat potensi enam item pada approver.
- Admin/super_admin diarahkan ke `/admin`, sehingga Panel Admin tidak perlu masuk bottom nav portal.
- Target mobile 360px.

Dampak:

- Label terpotong atau target sentuh terlalu kecil.
- Navigasi sulit digunakan.
- Horizontal overflow.

Mitigasi:

- Batasi bottom nav maksimal lima item.
- Jangan tampilkan Panel Admin di bottom nav portal; admin/super_admin sudah diarahkan ke `/admin`.
- Gunakan ikon inline SVG + label pendek.
- Target sentuh minimal 44px.
- Uji 320px dan 360px.
- Sidebar desktop dan bottom nav mobile tidak boleh aktif bersamaan.

Verifikasi:

- Tidak ada horizontal scroll di 320px.
- Semua item bisa di-tap tanpa saling menimpa.
- `aria-current` hanya pada halaman aktif.

### R-09 — Admin/super_admin mencoba membuka Beranda

Bukti:

- `EmployeeContract::findByUserId()` dapat mengembalikan null.
- Admin dan super_admin bisa login, tetapi tidak membutuhkan dashboard employee.
- Dashboard membutuhkan employee untuk saldo dan riwayat.

Dampak:

- Null pointer atau halaman kosong tanpa penjelasan.
- Admin bingung karena dashboard tidak relevan.

Mitigasi:

- Keputusan P0: admin/super_admin yang membuka `/beranda` diarahkan ke `/admin`.
- Route dashboard hanya merender data untuk employee; jangan render dashboard admin.
- Action dan komponen tetap nullable-safe untuk employee tanpa profil.
- Tampilkan empty state “Profil employee tidak ditemukan” jika employee valid tetapi profilnya hilang.
- Jangan menampilkan saldo 0 jika artinya tidak ada profil; gunakan “—”.

Verifikasi:

- Admin/super_admin membuka `/beranda` → redirect `/admin`.
- Employee tanpa profil tetap mendapat halaman 200 dengan empty state.
- Tidak ada error 500.

### R-10 — Data employee lain melalui parameter

Bukti:

- Dashboard membutuhkan employee ID untuk query.
- Input dari browser tidak boleh dipercaya.

Dampak:

- IDOR: employee dapat melihat data employee lain dengan mengubah parameter.

Mitigasi:

- Ambil employee dari `Auth::id()` di server.
- Jangan menambahkan public property `employeeId` yang dapat diubah dari request.
- Semua Contract scoped menerima employee ID dari server, bukan dari form.
- Detail request tetap memakai Policy yang ada.
- Tambahkan test A/B.

Verifikasi:

- Mengubah parameter tidak mengubah data yang tampil.
- Test isolasi data lulus.
- Test detail request tetap menolak employee lain.

### R-11 — Worktree kotor dan perubahan tertimpa

Bukti:

- Worktree memiliki banyak file modified/untracked dari fase sebelumnya.
- `docs/planning/` sebelumnya untracked.
- Perubahan UI menyentuh layout dan route yang sama.

Dampak:

- Pekerjaan lama hilang atau tercampur.
- Diff sulit ditinjau.
- Test gagal karena perubahan yang tidak terkait.

Mitigasi:

- Sebelum edit, jalankan `git status` dan `git diff` untuk file target.
- Batasi perubahan pada file yang tercantum di rencana.
- Jangan menjalankan `git checkout`, `git reset`, atau revert tanpa izin.
- Jangan commit sebelum diminta.
- Pisahkan perubahan domain Contract dan perubahan UI dalam urutan fase.

Verifikasi:

- Diff hanya menyentuh file yang direncanakan.
- Test berjalan pada worktree yang sama.
- Tidak ada file sensibilitas yang tidak sengaja berubah.

### R-12 — Beban aset dan drift visual

Bukti:

- Referensi memakai Inter/Plus Jakarta Sans.
- Portal saat ini memakai Instrument Sans.
- Tidak ada framework frontend tambahan.

Dampak:

- Font eksternal memperlambat mobile.
- Penambahan library ikon/font memperbesar bundle.
- Tampilan tidak konsisten dengan halaman portal lain.

Mitigasi:

- Pertahankan Instrument Sans dan token indigo yang ada.
- Gunakan ikon inline SVG, bukan library.
- Tidak menambah font eksternal, CDN, atau package.
- Gunakan utility Tailwind yang sudah ada; jangan membuat design system baru.
- Jika ingin mengikuti biru dslabs, lakukan sebagai keputusan desain terpisah dan ukur kontras.

Verifikasi:

- `npm run build` lulus.
- Tidak ada request font/CDN baru.
- Perbedaan visual dengan halaman lama minimal.

### R-13 — Memaksakan fitur tanpa domain

Bukti:

- Attendance, kalender, lembur, expiry warning, dan slip gaji belum tersedia sebagai domain/Contract.
- Dokumen P4 menyebut sebagian fitur tersebut sebagai “jika domain ada”.

Dampak:

- Data palsu atau tombol mati.
- Scope melebar ke modul baru.
- Test tidak bisa dibuat dengan benar.

Mitigasi:

- Hanya tampilkan saldo cuti, kuota terlambat, count pengajuan, recent requests, quick actions, dan notifikasi.
- Jangan membuat UI kalender/attendance/lembur pada fase ini.
- Catat fitur tersebut sebagai follow-up terpisah.
- Jika owner meminta, buat PRD/Contract baru sebelum coding.

Verifikasi:

- Tidak ada placeholder “segera hadir” yang terlihat seperti fitur aktif.
- Setiap kartu punya sumber data nyata.

### R-14 — Action dashboard Filament berubah

Bukti:

- `GetLeaveDashboardSummary` dan `LeaveDashboardSummary` dipakai `LeaveRequestSummaryWidget`.
- Action tersebut global dan memiliki test sendiri.

Dampak:

- Widget Filament menampilkan angka salah.
- Test lama gagal.

Mitigasi:

- Jangan mengubah signature atau perilaku action global.
- Buat action terpisah untuk Beranda.
- Jalankan test `GetLeaveDashboardSummaryTest`.
- Tambahkan test bahwa widget/action global tetap mengembalikan count seluruh karyawan.

Verifikasi:

- Test action global lulus.
- Widget Filament masih menampilkan “Seluruh karyawan”.

### R-15 — Pelanggaran boundary modul

Bukti:

- Shell hanya boleh memakai Contract/DTO/Enum/Event modul lain.
- Rencana menambah method ke Contract Leave.

Dampak:

- Architecture test gagal.
- Modul menjadi saling bergantung.

Mitigasi:

- Tambahkan method hanya di `Modules\Leave\Contracts`.
- Implementasi di `Modules\Leave\Actions` dan repository internal Leave.
- Jangan mengimpor `Modules\Leave\Models` dari `app/Livewire` atau `app/Actions`.
- Jangan query tabel `employees` dari Beranda.
- Jalankan `composer analyse` dan architecture tests.

Verifikasi:

- `tests/Architecture` lulus.
- Tidak ada import model internal modul dari shell.
- Tidak ada query lintas modul baru.

## 4. Urutan Perbaikan Risiko

1. Keputusan route/redirect dan quick action sudah selesai pada P0.
2. Tambahkan API scoped Leave dan test isolasi data.
3. Pisahkan layout guest dan portal.
4. Ubah landing, redirect, dan test auth.
5. Bangun shell desktop/mobile.
6. Bangun Beranda dengan data pribadi.
7. Ukur query, perbaiki performa, lalu jalankan QA aksesibilitas.
8. Jalankan `composer check`, `npm run build`, dan smoke test route.

## 5. Stop Conditions

Hentikan implementasi dan minta keputusan owner jika:

- `/beranda` tidak bisa dibuat tanpa melanggar boundary modul.
- Count persetujuan membutuhkan query baru yang berat dan tidak ada Contract yang sesuai.
- Perubahan layout mengharuskan refactor besar pada semua komponen Livewire.
- Test lama tidak bisa diperbarui tanpa mengubah acceptance produk.
- Muncul kebutuhan fitur kalender, attendance, lembur, atau expiry yang belum punya domain.
- Query budget Beranda tidak tercapai setelah scoped API ditambahkan.

## 6. Checklist Verifikasi Rilis

- [ ] `php artisan route:list` menunjukkan `/`, `/beranda`, `/login`, `/admin/login`, dan route portal lama.
- [ ] Guest `/` mendapat landing, bukan redirect.
- [ ] Employee login menuju `/beranda`.
- [ ] Admin/super_admin menuju `/admin`.
- [ ] `/beranda` menampilkan hanya data employee yang login.
- [ ] Employee B tidak terlihat pada data employee A.
- [ ] Recent list maksimal lima dan tidak memuat seluruh riwayat.
- [ ] Saldo dan kuota berasal dari Contract.
- [ ] Layout login tidak memiliki sidebar/bottom nav.
- [ ] Sidebar desktop dan bottom nav mobile tidak tampil bersamaan.
- [ ] Bell hanya satu instance dan poll 30 detik.
- [ ] Semua quick action menghasilkan halaman yang valid.
- [ ] Tidak ada horizontal scroll pada 320px/360px.
- [ ] `composer check` lulus.
- [ ] `npm run build` lulus.
- [ ] Tidak ada migration, package baru, atau perubahan ledger.
- [ ] Tidak ada commit sebelum diminta.
