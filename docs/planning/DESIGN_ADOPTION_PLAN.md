# Rencana Adopsi Design System: dslabs/hris → kreasi-hris (Laravel 13)

**Status:** Perencanaan Disetujui  
**Tanggal:** 2026-12-02  
**Target Platform:** Laravel 13, Livewire 3, Tailwind 4 (`@tailwindcss/vite`), Filament 5  
**Referensi Utama:** Project `D:\DANDY\WEBSITE\dslabs\hris` (`DESIGN.md` & `globals.css`)  
**Bahasa UI:** Bahasa Indonesia  

---

## 1. Ringkasan & Tujuan

Rencana ini menetapkan langkah-langkah untuk mengadopsi secara presisi *design system*, tata letak (*layout*), palet warna, tipografi, dan komponen UI dari project referensi Next.js (`dslabs/hris`) ke dalam project **kreasi-hris** berbasis **Laravel 13 + Livewire 3 + Tailwind 4**.

---

## 2. Status Lingkungan & Persyaratan Teknis

| Item | Status | Catatan |
|---|---|---|
| **Framework Laravel** | Laravel 13.17 | Versi utama terbaru |
| **Laravel Boost** | `laravel/boost` ^2.10 | Terinstall sebagai `dev-dependency` |
| **PHP Version** | `^8.3` | Sesuai `composer.json` |
| **Tailwind CSS** | Tailwind 4 (`@tailwindcss/vite`) | Konfigurasi via `@theme` & CSS Variables |
| **Icon Set** | SVG Inline via `<x-portal.icon>` | Mapped ke icon Lucide |
| **Form & Table Engine** | Livewire 3 + Blade Components | Modular monolith architecture |

---

## 3. Spesifikasi Design System (Design Tokens)

### 3.1 Palet Warna & Token Semantik

#### A. Warna Dasar & Netral
- **Brand Primary 600:** `#1D4ED8` (`bg-blue-600`) — Tombol aksi utama, active tab, branding
- **Brand Primary 700:** `#1E40AF` (`bg-blue-700`) — Hover/Pressed state tombol utama
- **Brand Primary 50:** `#EFF6FF` (`bg-blue-50`) — Background nav aktif & row selection
- **Surface Canvas:** `#F8FAFC` (`bg-slate-50`) — Background utama halaman
- **Surface Card:** `#FFFFFF` (`bg-white`) — Container kartu, tabel, dan form
- **Surface Subtle:** `#F1F5F9` (`bg-slate-100`) — Divider, header tabel
- **Border Default:** `#E2E8F0` (`border-slate-200`) — Border kartu & input
- **Text Main:** `#0F172A` (`text-slate-900`) — Heading & teks utama
- **Text Muted:** `#64748B` (`text-slate-500`) — Subtitle, label, timestamp

#### B. Status Badges Semantik
| Status | Class Utility / Tokens | Icon | Arti Bisnis |
|---|---|---|---|
| **Diajukan / Menunggu (PENDING)** | `border border-amber-200 bg-amber-100 text-amber-800` | `Clock` | Menunggu verifikasi atasan |
| **Disetujui (APPROVED)** | `border border-emerald-200 bg-emerald-100 text-emerald-800` | `CheckCircle2` | Permohonan disetujui resmi |
| **Ditolak (REJECTED)** | `border border-red-200 bg-red-100 text-red-800` | `XCircle` | Ditolak approver dengan alasan |
| **Dibatalkan (CANCELLED)** | `border border-slate-200 bg-slate-100 text-slate-600` | `Ban` | Dibatalkan sebelum/sesudah persetujuan |
| **Minta Batal (CANCELLATION_REQUESTED)** | `border border-orange-200 bg-orange-100 text-orange-800` | `AlertCircle` | Karyawan meminta pembatalan |
| **Draf (DRAFT)** | `border border-gray-200 bg-gray-100 text-gray-700` | `FileEdit` | Disimpan sebelum disubmit |

#### C. Aksen Modul Kategori (Module Accents)
- **Cuti (Leave):** Indigo (`#4F46E5` / `bg-indigo-50 text-indigo-700 border-indigo-200`)
- **Izin (Permit):** Cyan / Teal (`#0891B2` / `bg-cyan-50 text-cyan-700 border-cyan-200`)
- **Lembur (Overtime):** Amber / Orange (`#D97706` / `bg-amber-50 text-amber-700 border-amber-200`)
- **Perubahan Shift (Shift):** Purple (`#7C3AED` / `bg-purple-50 text-purple-700 border-purple-200`)

---

## 4. Arsitektur Shell Layout & Navigasi

### 4.1 Layout Desktop & Mobile
- **Sidebar Desktop (≥1024px):** Fixed left 256px (`width: 256px`), background `#f7f8ff`, border right `#e2eafb`, shadow `1px 0 8px #102a5708`.
- **Topbar Desktop:** Sticky top 72px, background white, border bottom `var(--line)`. Memuat identitas role, notifikasi bell (dengan unread count badge), dan profil avatar.
- **Content Area:** `max-width: 1440px`, margin auto, padding `30px 32px 64px`.
- **Mobile (<1024px):** Slide-over sidebar tersembunyi dengan overlay backdrop; bottom navigation bar tetap di layar bawah (<640px).

### 4.2 Struktur Navigasi Menu
1. **Menu Utama:** Dashboard (`/beranda`)
2. **Pengajuan Saya:** Daftar Pengajuan (`/pengajuan/saya`), Ajukan Cuti (`/pengajuan/baru`), Ajukan Izin
3. **Persetujuan (Approver & Admin):** Antrean Menunggu (`/persetujuan`)
4. **Aktivitas & Akun:** Riwayat Pengajuan, Profil Saya (`/akun`)
5. **Administrasi HR (Admin Only):** Panel Admin (`/admin`)

---

## 5. Perpustakaan Komponen Blade (`resources/views/components/ui/`)

| Komponen | Mapped Source | Fungsi |
|---|---|---|
| `<x-ui.status-badge>` | `ui.tsx:StatusBadge` | Badge status permohonan semantik |
| `<x-ui.metric-card>` | `globals.css:.metric-card` | Kartu statistik dashboard (4 varian warna) |
| `<x-ui.quick-action>` | `globals.css:.quick-action` | Aksi cepat pengajuan 4 modul dengan aksen visual |
| `<x-ui.request-table>` | `ui.tsx:RequestTable` | Tabel responsif desktop + list kartu mobile |
| `<x-ui.request-form-layout>` | `globals.css:.request-layout` | Layout form 2-kolom desktop (form + sticky aside summary) |
| `<x-ui.timeline>` | `ui.tsx:Timeline` | Stepper vertikal jejak audit permohonan |
| `<x-ui.empty-state>` | `ui.tsx:EmptyState` | Empty state dengan ilustrasi/pesan & CTA |
| `<x-ui.page-hero>` | `globals.css:.dashboard-hero` | Hero banner gradient dengan lingkaran dekoratif |
| `<x-ui.filter-panel>` | `globals.css:.filter-panel` | Filter bar multivariat |

---

## 6. Rencana Implementasi Bertahap

### Tahap 1: Fondasi CSS & Design Tokens
- Perbarui `resources/css/app.css` dengan token warna `:root` dan utility class pendukung (`.hris-app`, `.shell-sidebar`, `.surface-card`, `.dashboard-hero`, `.metric-card`, `.quick-action`, dll).
- Pastikan font Inter & Plus Jakarta Sans terkonfigurasi.

### Tahap 2: Komponen Layout & Navigasi Portal
- Perbarui `resources/views/layouts/app.blade.php` untuk mengadopsi struktur `AppShell`.
- Perbarui `resources/views/livewire/portal-navigation.blade.php` sesuai hirarki menu baru.

### Tahap 3: Pembuatan Komponen UI Reusable
- Buat komponen Blade di `resources/views/components/ui/` (`status-badge`, `metric-card`, `quick-action`, `request-table`, `timeline`, `empty-state`, `page-hero`).

### Tahap 4: Pembaharuan Halaman Livewire
- **Beranda (`/beranda`):** Hero banner, 4 metric cards, 4 quick actions, persetujuan banner (approver), 5 pengajuan terbaru.
- **Form Pengajuan (`/pengajuan/baru`):** Layout 2-kolom (Form & Sticky Summary), live quota check, kalkulasi hari kerja.
- **Detail Pengajuan (`/pengajuan/{id}`):** Card status, rincian permohonan, & vertical stepper timeline.
- **Daftar Pengajuan (`/pengajuan/saya`):** Filter panel & request table responsif.
- **Persetujuan (`/persetujuan`):** Antrean approval dengan filter & modal detail keputusan.
- **Akun & Auth (`/akun`, `/login`, `/forgot-password`):** Banner profil & login split-shell.

---

## 7. Verifikasi & Pengujian

Sebelum menyelesaikan setiap tahapan, jalankan perintah berikut untuk memastikan tidak ada kesalahan atau regresi:

```bash
composer check      # Pint (linting) + PHPStan/Larastan (analysis) + Pest (test suite)
npm run build       # Build asset frontend Vite
```

---

## 8. Catatan Penting
- **Jangan mengubah logika domain** (Leave balance ledger, working day calculation, status machine).
- **Semua visual tetap menggunakan bahasa Indonesia**.
- **Tidak ada library JS baru** yang ditambahkan tanpa persetujuan.
