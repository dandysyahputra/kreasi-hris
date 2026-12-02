# P0 Baseline Report — Beranda Portal Karyawan

Status: Baseline teknis selesai; keputusan owner tercatat  
Tanggal: 2026-12-02  
Terkait: `docs/planning/BERANDA_UI_IMPLEMENTATION_PLAN.md`, `docs/planning/BERANDA_UI_RISK_MITIGATION_PLAN.md`  
Perubahan kode: tidak ada

## 1. Environment Terverifikasi

| Item | Nilai |
|---|---|
| PHP | 8.3.30 |
| Laravel | 13.44.1 |
| Livewire | 4.4.10 |
| Test baseline | 177 test lulus, 1445 assertions |

## 2. Route Inventory

Perintah `php artisan route:list --except-vendor` tidak menampilkan route halaman Livewire karena action-nya berasal dari vendor. Gunakan `php artisan route:list --only-vendor` atau filter JSON untuk melihat route portal. Ini bukan bug aplikasi.

Route portal yang terverifikasi:

| Method | URI | Name | Middleware |
|---|---|---|---|
| GET | `/` | - | web |
| GET | `/login` | `login` | web |
| GET | `/forgot-password` | `password.request` | web |
| GET | `/reset-password/{token}` | `password.reset` | web |
| GET | `/akun` | `account.show` | web, auth |
| GET | `/pengajuan` | `leave-requests.create` | web, auth |
| GET | `/pengajuan/baru` | `leave-requests.form` | web, auth |
| GET | `/pengajuan/saya` | `leave-requests.index` | web, auth |
| GET | `/pengajuan/{leaveRequest}` | `leave-requests.show` | web, auth |
| GET | `/persetujuan` | `approvals.inbox` | web, auth |
| GET | `/admin/login` | `filament.admin.auth.login` | Filament panel middleware |
| GET | `/admin` | `filament.admin.pages.dashboard` | Filament panel middleware |

Fakta:

- `/beranda` belum terdaftar.
- Root `/` masih berupa closure redirect: guest ke `login`, user login ke `redirectPath()`.
- `User::redirectPath()` masih mengarahkan employee ke `/pengajuan`.
- Admin dan super_admin memakai panel Filament di `/admin`; halaman login panel tersedia di `/admin/login`.

## 3. Livewire Layout

Fakta dari dokumentasi Livewire 4 yang terpasang:

- Default layout adalah `layouts::app`, yaitu `resources/views/layouts/app.blade.php`.
- `#[Layout('layouts::guest')]` dapat dipasang pada full-page component untuk memakai layout lain.
- Alternatif: `return $this->view()->layout('layouts::guest')` pada `render()`.
- `#[Layout]` hanya berlaku untuk full-page component, bukan komponen biasa.
- Layout wajib memiliki `{{ $slot }}`.

Implikasi:

- Login, forgot password, dan reset password saat ini memakai layout default `layouts::app` karena tidak punya layout khusus.
- Pemisahan layout guest dan portal dapat dilakukan tanpa mengubah config global.
- Verifikasi sintaks sudah dilakukan; tidak perlu membuat `config/livewire.php` baru.

## 4. Query Baseline

Diukur pada database lokal, employee id `1` dengan satu request:

| Operasi | Query count | Catatan |
|---|---:|---|
| `GetLeaveDashboardSummary::handle()` | 5 | Count global + lookup employee/type/saldo |
| `LeaveRequestContract::forEmployee(1)` | 4 | Bertambah dua lookup per request karena `toData()` |
| `LeaveBalanceContract::annualBalanceFor(1)` | 2 | Saldo cuti tahunan |

Catatan:

- Ini adalah query data-layer, bukan query penuh satu halaman HTTP.
- `forEmployee()` mengambil seluruh riwayat; query count akan tumbuh seiring jumlah request.
- `GetLeaveDashboardSummary` menghitung data global dan dipakai widget Filament “Seluruh karyawan”; action ini tidak boleh dipakai untuk Beranda pribadi.
- Baseline lengkap halaman Beranda akan diukur setelah implementasi P1/P4 dengan query log yang sama.

## 5. Baseline Data Dan Kode

- `employees` tidak memiliki kolom `name`; nama employee berasal dari relasi/user atau DTO terkait. Jangan menambah kolom baru tanpa requirement.
- `EmployeeContract` hanya menyediakan `findById`, `findByUserId`, dan `activeEmployees`.
- `LeaveRequestContract` belum memiliki count/recent scoped per employee.
- `LeaveBalancePanel` sudah memakai `annualBalanceFor()` dan `monthlyQuotaFor()`; logikanya dapat dijadikan acuan.
- `NotificationBell` memakai polling 30 detik dan maksimal 8 notifikasi.
- `PortalNavigation` memindai `activeEmployees()` untuk menentukan akses Persetujuan.
- Worktree masih kotor dari fase sebelumnya; jangan revert atau commit tanpa instruksi.

## 6. Keputusan Owner (P0)

| Topik | Keputusan |
|---|---|
| Admin/super_admin membuka `/beranda` | Redirect ke `/admin` |
| Tiga quick action | Ajukan Cuti, Ajukan Izin/Sakit, Riwayat Pengajuan |
| Prefill jenis cuti | Tidak; semua membuka form generik atau halaman riwayat |
| Kartu Persetujuan Menunggu | Tautan tanpa angka pada rilis pertama |
| Warna brand | Tetap indigo portal |
| Nama route dashboard | `portal.dashboard` dengan path `/beranda` |
| Admin memakai Beranda | Tidak; admin diarahkan ke panel |

## 7. P0 Status

- [x] Environment dan versi diverifikasi.
- [x] Route portal dan middleware diverifikasi.
- [x] Perilaku default layout Livewire diverifikasi dari dokumentasi versi terpasang.
- [x] Query baseline data-layer dicatat.
- [x] Risiko global summary dan N+1 dicatat.
- [x] Keputusan owner dikonfirmasi.
- [ ] P1 belum dimulai.
