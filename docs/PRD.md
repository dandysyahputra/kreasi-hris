# PRD — HRIS Kreasi Advertising (Modul Pengajuan Karyawan)

| | |
|---|---|
| **Status** | v0.3 (selaras dengan keputusan D1–D13) |
| **Tanggal** | 30 November 2026 |
| **Pemilik / developer** | Kreasi Advertising (dikerjakan sendirian, dengan AI agent opencode) |
| **Target** | Pilot semua karyawan dalam ±1 minggu, secepat mungkin |
| **Stack** | PHP 8.3, Laravel 13, MySQL, Filament 5 (admin) + Livewire (portal karyawan), shared hosting |

> Item bertanda **[ASUMSI]** adalah nilai default yang saya isi karena belum ada jawaban atau aturan tertulis. Item **[VERIFIKASI]** perlu dikonfirmasi dengan pimpinan sebelum dianggap final. Perusahaan belum punya peraturan cuti tertulis, jadi seluruh angka di dokumen ini sebaiknya disahkan pimpinan.

---

## 1. Problem Statement

Kreasi Advertising (±15 karyawan, 1 lokasi, tidak ada HR khusus) belum punya sistem untuk pengajuan cuti, sakit, izin, dan sejenisnya. Akibatnya saldo cuti tidak tercatat rapi, persetujuan atasan tidak terdokumentasi, dan aturan cuti belum seragam. Sistem ini menyediakan satu tempat bagi karyawan untuk mengajukan, bagi atasan/penanggung jawab untuk menyetujui langsung dari HP, dan bagi perusahaan untuk menyimpan catatan yang bisa ditelusuri.

## 2. Goals

1. **Semua pengajuan lewat sistem**: 100% pengajuan karyawan tercatat di aplikasi dalam 2 minggu setelah pilot.
2. **Saldo akurat dan bisa ditelusuri**: setiap angka saldo dapat dijelaskan dari riwayat transaksi.
3. **Persetujuan cepat tanpa HR**: median waktu keputusan ≤ 1 hari kerja; atasan dapat memproses dari HP.
4. **Aturan fleksibel**: kuota dan syarat tiap jenis pengajuan bisa diubah lewat panel admin tanpa mengubah kode.
5. **AI yang benar-benar mempermudah (P1)**: karyawan cukup mengetik di chat, sistem menyiapkan pengajuan yang tinggal dikonfirmasi, tanpa mengirim data pribadi ke penyedia AI.

## 3. Non-Goals (v1)

| Di luar cakupan | Alasan |
|---|---|
| Payroll / potongan gaji | Domain terpisah |
| Absensi, fingerprint, GPS | Proyek terpisah |
| WhatsApp | Notifikasi cukup di aplikasi + email dulu |
| Aplikasi Android/iOS | Nanti; v1 web responsif. Arsitektur disiapkan agar API mudah ditambah (P2) |
| Multi-cabang, approval multi-level | Perusahaan 1 lokasi, approval 1 tahap |
| Jenis pengajuan di luar core (lembur, reimburse, haji/umrah, dll.) | Fokus core dulu |
| Asisten kebijakan (RAG) | Belum ada dokumen peraturan; tidak ada gunanya sekarang |
| AI yang memutuskan persetujuan | Keputusan tetap manusia |
| Migrasi data lama | Data dimulai dari nol |

## 4. Persona dan peran

| Persona | Peran sistem | Kebutuhan utama |
|---|---|---|
| **Karyawan** | `employee` | Mengajukan, melihat saldo dan status, membatalkan, menerima notifikasi |
| **Atasan / penanggung jawab** | `employee` yang menjadi `approver` karyawan lain | Menyetujui/menolak pengajuan anak buah langsung dari HP |
| **Admin** | `admin` | Kelola karyawan, kalender libur, dan **mengonfirmasi ke atasan lalu memproses pengajuan saat atasan tidak tersedia** |
| **Super admin** | `super_admin` | Semua hak admin + konfigurasi jenis pengajuan + **satu-satunya yang boleh koreksi saldo manual** (setelah berdiskusi dengan atasan) |

"Atasan" bukan peran terpisah. Seseorang adalah atasan jika ia terdaftar sebagai `approver` bagi karyawan lain.

## 5. User Stories

**Karyawan**
- Sebagai karyawan, saya ingin mengajukan cuti/izin dengan memilih jenis dan tanggal agar atasan bisa memprosesnya.
- Sebagai karyawan, saya ingin melihat sisa saldo cuti dan sisa kuota izin terlambat bulan ini sebelum mengajukan.
- Sebagai karyawan, saya ingin mengunggah surat dokter (opsional) agar pengajuan sakit saya lebih meyakinkan.
- Sebagai karyawan, saya ingin membatalkan pengajuan yang belum diproses agar saldo tidak terpakai sia-sia.
- Sebagai karyawan, saya ingin tahu status dan alasan penolakan lewat notifikasi di aplikasi.
- *(P1)* Sebagai karyawan, saya ingin mengetik "besok saya izin datang telat jam 10" di chat dan pengajuan langsung disiapkan, saya tinggal menekan "Ajukan".

**Atasan / penanggung jawab**
- Sebagai atasan, saya ingin menerima notifikasi dan menyetujui/menolak pengajuan dari HP agar anak buah tidak menunggu.
- Sebagai atasan, saya ingin melihat siapa saja di tim saya yang sedang izin/cuti agar bisa mengatur pekerjaan.

**Admin**
- Sebagai admin, saat atasan tidak bisa mengakses sistem, saya ingin memproses pengajuan atas nama atasan setelah mengonfirmasi ke beliau, dengan catatan wajib (siapa yang dikonfirmasi, lewat apa).
- Sebagai admin, saya ingin mengelola kalender libur dan data karyawan.

**Super admin**
- Sebagai super admin, saya ingin mengubah aturan jenis pengajuan dan mengoreksi saldo dengan alasan yang tercatat.

**Edge case**
- Pengajuan tumpang tindih dengan pengajuan lain → ditolak sistem.
- Karyawan tanpa atasan (mis. pimpinan tertinggi) → persetujuan oleh super admin; tidak boleh menyetujui pengajuan sendiri.
- Pengajuan jenis yang belum berhak dipakai (mis. cuti tahunan selama masa training) → ditolak dengan pesan jelas.

## 6. Requirements

### P0 — wajib untuk pilot

**R1. Autentikasi dan peran**
- Satu halaman login email + password dipakai employee, admin, dan super admin, tanpa pendaftaran mandiri. Akun dibuat admin; reset password lewat email tersedia untuk ketiga peran.
- Peran: `super_admin`, `admin`, `employee` (enum `Modules\Identity\Enums\UserRole`; tidak perlu package permission). Tidak ada peran HR; "Atasan" adalah relasi `approver`, bukan peran.
- Tamu melihat satu tombol login bersama di root `/`; login mengarahkan pengguna ke portal atau panel admin sesuai peran. Guest yang membuka panel admin juga memakai halaman login bersama.
- *Acceptance:* Given karyawan biasa, When membuka panel admin, Then ditolak (403). Given pengajuan milik karyawan lain yang bukan anak buahnya, When atasan lain mencoba membuka, Then ditolak.

**R2. Data karyawan**
- Nama, email, tanggal masuk, status aktif, `approver` (atasan/penanggung jawab). Masa training = 3 bulan sejak tanggal masuk (dihitung, bukan flag manual).
- *Acceptance:* Given karyawan masuk 1 September, When dicek pada 2 Desember, Then status masa training sudah selesai (≥ 3 bulan).

**R3. Jenis pengajuan yang dapat dikonfigurasi**
- Atribut per jenis: kode, nama, satuan (`hari` atau `kali`), cara hitung hari (`hari kerja` atau `hari kalender`), memotong saldo cuti, lampiran (tidak/opsional/wajib), minimal pengajuan H-n, boleh mundur, batas per periode (tahun/bulan/per kejadian).
- Seed default: lihat bagian 7.
- *Acceptance:* Given super admin menambah jenis baru, When karyawan membuka form, Then jenis itu muncul tanpa deploy ulang.

**R4. Aturan hak cuti berbasis masa kerja (fleksibel)**
- Aturan hak cuti tahunan disimpan sebagai data (rentang masa kerja → jumlah hari), bukan kode.
- Default **[ASUMSI]**: masa kerja < 3 bulan = 0; 3 bulan sampai < 12 bulan = 6 hari; setiap ulang tahun kerja ke-12 bulan dan seterusnya = 12 hari per tahun.
- Entri kedaluwarsa dicatat di ledger sebelum pemberian hak baru. Carry-over default: tidak ada. Sakit dan izin terlambat tidak memotong saldo cuti tahunan **[ASUMSI]**.
- *Acceptance:* Given karyawan genap 3 bulan hari ini, When proses pemberian hak berjalan, Then saldo +6 hari tercatat sekali (tidak ganda jika dijalankan ulang).

**R5. Form pengajuan dan perhitungan hari**
- Pilih jenis, tanggal, alasan, lampiran (jika ada). Hari dihitung otomatis: **hari kerja = Senin–Sabtu** (Minggu libur) dikurangi libur nasional/cuti bersama dari kalender, kecuali jenis memakai hari kalender.
- *Acceptance:* Given pengajuan Jumat–Senin, When dikirim, Then hari kerja terhitung 3 (Jumat, Sabtu, Senin).
- *Acceptance:* Given jenis memotong saldo dan saldo kurang, When dikirim, Then ditolak dengan pesan saldo.

**R6. Izin datang terlambat**
- Jenis berbasis kejadian (bukan hari): karyawan memilih tanggal dan jam perkiraan tiba **paling lambat 12:00**; kuota **3 kali per bulan kalender**; satu kejadian per hari; tidak memotong saldo cuti **[ASUMSI]**.
- *Acceptance:* Given sudah 3 izin terlambat disetujui/diajukan bulan ini, When mengajukan yang ke-4, Then ditolak. Given jam tiba 12:30, Then ditolak.

**R7. Saldo cuti berbasis ledger**
- Saldo = jumlah transaksi (pemberian, pemakaian, pembalikan, koreksi, kedaluwarsa); tidak pernah diubah langsung.
- *Acceptance:* Given pengajuan disetujui, Then satu transaksi pemakaian tercatat; Given pengajuan yang sudah disetujui dibatalkan, Then transaksi pembalik tercatat.

**R8. Persetujuan satu tahap**
- Pengajuan dibuat langsung sebagai `submitted`. Status: `submitted`, `approved`, `rejected`, `cancelled`. Catatan persetujuan wajib minimal 5 karakter; alasan wajib saat menolak.
- Pengajuan langsung ke `employees.approver_id`. Jika approver kosong atau sama dengan pemohon, pengajuan hanya jatuh ke super admin. Tidak ada eskalasi bertingkat dan tidak ada auto-approval.
- **Pengganti atasan**: admin dapat memproses atas nama atasan dengan catatan wajib berisi siapa yang dihubungi dan lewat kanal apa; riwayat menandai "diproses admin atas nama atasan".
- *Acceptance:* Given pengajuan menunggu atasan, When admin memproses tanpa catatan konfirmasi, Then ditolak sistem. Given pengajuan milik admin sendiri, Then admin tidak bisa menyetujuinya sendiri.

**R9. Notifikasi**
- Di aplikasi (ikon lonceng, daftar notifikasi, jumlah belum dibaca) **dan** email, saat: diajukan (ke atasan), disetujui/ditolak/dibatalkan (ke pemohon).
- Dikirim lewat queue berbasis database (cocok untuk shared hosting). Hanya tabel `notifications` bawaan Laravel; tanpa tabel delivery-log atau preferensi notifikasi.

**R10. Kalender libur**
- Admin mengelola libur nasional dan cuti bersama. Dipakai untuk perhitungan hari.
- Kalender manual adalah sumber kebenaran. Sinkronisasi API opsional hanya lewat perintah Artisan atau tombol admin, tidak dijadwalkan, dan tidak menimpa baris buatan manual. Tidak mengirim data pribadi ke penyedia libur.

**R11. Koreksi saldo manual**
- Hanya `super_admin`; wajib alasan dan catatan "didiskusikan dengan: <atasan>"; tercatat di ledger dan audit log.

**R12. Audit log**
- Perubahan pengajuan, saldo, konfigurasi, dan data karyawan tercatat (siapa, apa, kapan, sebelum/sesudah).

### P1 — setelah pilot berjalan

- **R13. Pengajuan lewat chat (AI)** — spesifikasi di bagian 8.
- **R14. Kalender cuti tim** untuk atasan/semua.
- **R15. Rekap bulanan** per karyawan dengan ekspor Excel/CSV.

### P2 — belum dibangun (jaga agar arsitektur tidak menutup jalannya)

- REST API (Sanctum) untuk aplikasi Android/iOS.
- Notifikasi push dan WhatsApp.
- Jenis pengajuan lain (lembur, reimburse, haji/umrah, dll.) dan persetujuan multi-level.
- Asisten kebijakan (RAG) setelah peraturan tertulis tersedia.

## 7. Jenis pengajuan default (seed awal) — **[ASUMSI] / [VERIFIKASI]**

Belum ada peraturan tertulis, jadi tabel ini hanya titik awal. Semuanya dapat diubah super admin di panel.

| Jenis | Satuan | Hak / kuota | Hitung | Potong saldo | Lampiran | Catatan |
|---|---|---|---|---|---|---|
| Cuti tahunan | hari | 0 (< 3 bln), 6 (3–<12 bln), 12/tahun (≥ 12 bln) | hari kerja | Ya | Tidak | Siklus default: per tanggal masuk. Carry-over default: tidak ada |
| Sakit | hari | Tidak dibatasi sistem | hari kerja | Tidak | Surat dokter **opsional** | Batas hari berturut-turut: belum ditentukan |
| Izin datang terlambat | kali | 3 kali/bulan, tiba ≤ 12:00 | per kejadian | Tidak (kuota sendiri) | Tidak | Satu kejadian per hari |
| Izin menikah | hari | 3 | hari kalender | Tidak | Opsional | **[VERIFIKASI]** |
| Cuti melahirkan | hari | 90 (±3 bulan) | hari kalender | Tidak | Opsional | **[VERIFIKASI]**: ketentuan resmi dapat berbeda untuk kondisi tertentu |

## 8. Fitur AI: pengajuan lewat chat (P1)

Provider untuk pengajuan lewat chat adalah **OpenCode Big Pickle** (`big-pickle`) melalui endpoint OpenAI-compatible OpenCode. Integrasi eksternal bersifat opt-in melalui `.env`; parser lokal tetap menjadi default. Fitur yang didukung hanya **pengajuan lewat chat** (P1); asisten kebijakan/RAG tetap P2 dan belum dibangun.

**Tujuan:** karyawan mengetik kalimat biasa, sistem menyiapkan pengajuan otomatis, karyawan cukup menekan **Ajukan**.

**Alur**
1. Karyawan mengetik, misalnya: "besok izin datang telat, sampai kantor jam 10".
2. Server mengirim ke penyedia AI **hanya teks pesan itu** plus instruksi dan tanggal hari ini. **Tidak** dikirim: nama, email, ID karyawan, saldo, riwayat pengajuan, nama atasan, lampiran.
3. AI mengembalikan JSON terstruktur: kode jenis, tanggal mulai/selesai, jam tiba (jika ada).
4. Server memvalidasi JSON dan menjalankan **aturan yang sama dengan form biasa** (dry run): hitung hari, cek saldo/kuota, cek tumpang tindih.
5. Karyawan melihat **pratinjau** (jenis, tanggal, jumlah hari, dampak ke saldo) dan memilih **Ajukan** atau **Ubah/Batal**. Tanpa konfirmasi, tidak ada pengajuan yang dibuat.
6. Jika AI gagal atau hasilnya tidak valid → tampilkan form manual yang terisi sebagian atau kosong.

**Aturan keras**
- AI tidak pernah mengajukan, menyetujui, atau mengubah saldo sendiri.
- Alasan/detail pribadi tidak diambil dari chat. Kolom alasan diisi karyawan di pratinjau. Tampilkan peringatan di kotak chat: *"Cukup tulis jenis dan tanggal. Jangan menulis detail kesehatan atau data pribadi."*
- Sebelum dikirim ke provider, server membuang pola jelas data pribadi (email, nomor telepon) dari teks.
- Provider dibungkus satu Contract; endpoint, model, dan API key lewat `.env`. Di tes selalu memakai fake.
- Pembatasan laju per pengguna (rate limit) agar kuota gratis tidak habis.
- **Provider gratis** (lewat opencode): umumnya kebijakan data penyedia gratis perlu dibaca dulu karena prompt bisa dipakai penyedia untuk peningkatan layanan. Pastikan ini sebelum rilis. Model gratis juga bisa kurang konsisten dalam format JSON, sehingga validasi ketat dan fallback ke form manual wajib ada.

**Acceptance (contoh)**
- Given pesan "cuti 15 sampai 17 Desember", When diproses, Then pratinjau menampilkan jenis cuti tahunan, 15–17 Desember, jumlah hari kerja yang benar, dan sisa saldo setelahnya, dan belum ada pengajuan tercipta.
- Given AI mengembalikan JSON rusak, Then pengguna diarahkan ke form manual tanpa error mentah.
- Given pesan berisi nomor telepon, Then nomor itu tidak ikut terkirim ke provider.

## 9. Arsitektur (ringkas)

**Modular monolith** dengan enam modul:

| Modul | Tanggung jawab |
|---|---|
| **Identity** | User, kredensial, dan enum peran (`super_admin`, `admin`, `employee`) |
| **Employee** | Data karyawan, tanggal masuk, status aktif, dan `approver_id` |
| **Leave** | Jenis pengajuan, aturan hak, ledger saldo, kalender libur, pengajuan, dan persetujuan (namespace `Approval` di dalam Leave) |
| **Notification** | Notifikasi di aplikasi dan email, mendengarkan event |
| **Document** | Metadata dan penyimpanan privat lampiran sensitif |
| **Ai** | Pengajuan lewat chat (P1); kosong dulu |

Shell `app/` menyediakan Livewire portal, panel Filament, dan orkestrasi UI. Persetujuan sengaja tidak jadi modul sendiri karena hanya satu tahap. Komunikasi antar-modul hanya lewat Contract, Event, dan DTO (lihat `AGENTS.md`). `app/` memanggil logika bisnis modul hanya lewat Contract; `App\Filament`, `App\Policies`, dan `App\Providers` boleh mereferensi model modul untuk form, tabel, policy, dan binding. Seluruh logika bisnis ada di Action class.

## 10. Model data (garis besar)

`users` (termasuk `role`), `employees` (user_id, join_date, approver_id, is_active), `leave_types`, `leave_entitlement_rules`, `leave_balance_entries` (ledger), `leave_requests`, `leave_request_decisions`, `holidays`, `audit_logs`, `notifications` (bawaan Laravel). Tanpa foreign key lintas modul yang mengikat modul satu sama lain secara keras selain yang disepakati di `AGENTS.md`.

## 11. Persyaratan non-fungsional

- **Shared hosting**: tanpa proses yang berjalan terus-menerus dan tanpa Redis/Horizon/Reverb. Queue memakai driver database yang diproses cron tiap menit; scheduler lewat satu cron `schedule:run`. Notifikasi di aplikasi memakai polling, bukan websocket. Aset frontend di-build di lokal lalu diunggah. Detail ada di `AGENTS.md`.
- **Zona waktu**: data disimpan UTC; tampilan memakai `config('app.display_timezone')` (default `Asia/Jakarta`). Kode domain tidak boleh menuliskan string zona waktu secara langsung.
- **Super admin produksi**: seeder demo hanya berjalan di `local`/`testing`. Di produksi, super admin dibuat lewat perintah Artisan eksplisit; tidak ada password bawaan.
- **Privasi dan keamanan**: lampiran (surat dokter) disimpan di disk privat dan hanya dilayani lewat route yang dicek otorisasinya; alasan sakit dan lampiran hanya terlihat oleh pemohon, atasan, dan admin/super admin. Perhatikan ketentuan pelindungan data pribadi yang berlaku **[VERIFIKASI]**.
- **Audit**: riwayat saldo dan keputusan tidak boleh dihapus oleh pengguna biasa.
- **Keandalan**: perhitungan hari, saldo, dan kuota bersifat deterministik dan dites otomatis.
- **Performa**: skala ±15 pengguna; cukup satu server dan satu database.
- **Backup**: backup database dan lampiran terjadwal; restore pernah dicoba.

## 12. Success Metrics

| Metrik | Jenis | Target |
|---|---|---|
| % pengajuan yang lewat sistem | Leading | ≥ 90% minggu 1, 100% minggu 2 |
| Median waktu keputusan | Leading | ≤ 1 hari kerja |
| Jumlah laporan bug kritis di minggu pilot | Leading | Dicatat, ditindaklanjuti dalam 2 hari |
| Selisih saldo vs hitungan manual (sampel) | Lagging | 0 |
| *(P1)* % pengajuan via chat yang dikonfirmasi tanpa diubah | Leading | ≥ 70% |
| *(P1)* % chat yang jatuh ke form manual karena gagal | Leading | ≤ 20% |

## 13. Rencana 1 minggu (realistis tapi ketat)

| Hari | Isi |
|---|---|
| 1 | Bootstrap proyek, modul, tes arsitektur, cek kompatibilitas hosting; Employee + login |
| 2 | Leave inti: jenis, aturan hak, ledger, kalender libur, hitung hari (tanpa UI), dengan tes |
| 3 | Form pengajuan, persetujuan atasan, pengganti oleh admin, panel admin Filament |
| 4 | Notifikasi (aplikasi + email), audit log, koreksi saldo |
| 5 | Deploy ke shared hosting, uji coba menyeluruh, perbaikan |
| 6–7 | Pilot semua karyawan; perbaikan cepat; **AI chat (R13) hanya jika inti sudah stabil** |

**Jika waktu mepet, potong dulu:** kalender cuti tim, rekap ekspor, AI chat. **Jangan dipotong:** ledger, tes hitung hari, audit log, otorisasi.

Satu minggu untuk satu orang yang bekerja dengan model gratis itu ambisius. Rilis inti pada hari 5–6 masuk akal; AI chat lebih aman diperlakukan sebagai tambahan setelah pilot berjalan.

## 14. Open Questions

**Blokir (jawab sebelum atau saat hari 1)**
1. **Owner**: Versi PHP di shared hosting, ekstensi yang tersedia (terutama `intl`, `mbstring`, `pdo_mysql`, `zip`), apakah ada akses SSH/Composer, bisa atur document root ke folder `public`, dan batas kirim email per jam. Ini menentukan versi Laravel/Filament yang bisa dipakai.
2. **Owner**: Siapa super admin dan siapa admin? Siapa menyetujui pengajuan atasan tertinggi (default: super admin)?
3. **Pimpinan**: Menyetujui nilai default di bagian 7 sebagai aturan sementara?

**Non-blokir**
4. Siklus cuti tahunan: per tanggal masuk (default) atau per tahun kalender? Ada carry-over (default: tidak)?
5. Apakah sakit dan izin terlambat memotong saldo (default: tidak)? Ada batas hari sakit berturut-turut?
6. Selama masa training, jenis apa saja yang boleh diajukan (default: semua kecuali cuti tahunan)?
7. Izin datang terlambat wajib persetujuan atasan (default: ya)?
8. Provider AI gratis: kebijakan datanya, batas permintaan, dan apakah modelnya andal untuk keluaran JSON.
9. Kapan email per karyawan di domain perusahaan siap? Sebelum itu, login memakai email yang sudah ada.
10. Apakah karyawan lapangan perlu aturan hari kerja berbeda (default: sama, Senin–Sabtu)?

---

## 15. Decision Log (D1–D13)

| ID | Keputusan |
|---|---|
| D1 | Enam modul: Identity, Employee, Leave, Notification, Document, Ai. Approval lifecycle berada di `Modules\Leave\Approval`, bukan modul terpisah. |
| D1a | Satu-satunya relasi Eloquent lintas batas yang diizinkan: `App\Models\User` ↔ `Modules\Employee\Models\Employee` (`user()` / `employee()`). |
| D1b | `app/` memanggil logika bisnis modul hanya lewat Contract. `App\Filament`, `App\Policies`, dan `App\Providers` boleh mereferensi model modul untuk form, tabel, policy, dan binding. |
| D2 | Hari kerja = Senin–Sabtu. Minggu dan tanggal dalam kalender libur bukan hari kerja. |
| D3 | Pengajuan dibuat langsung sebagai `submitted`. Status: `submitted`, `approved`, `rejected`, `cancelled`. Tidak ada status draft untuk pengguna. |
| D4 | Persetujuan satu tahap ke `employees.approver_id`. Catatan persetujuan wajib minimal 5 karakter. Admin hanya dapat memproses atas nama atasan dengan catatan wajib (siapa dihubungi, kanal apa). Tidak ada yang memutus pengajuan sendiri. Jika approver kosong atau pemohon sendiri, pengajuan jatuh ke super admin. Tanpa eskalasi berantai dan tanpa auto-approval. |
| D5 | Hanya tiga peran: `super_admin`, `admin`, `employee`. Tanpa Spatie permission dan tanpa peran HR. "Atasan" berasal dari relasi approver. |
| D6 | MySQL, Filament 5, Livewire, shared hosting, queue `database`, cron `schedule:run` + `queue:work`, polling notifikasi. Tanpa Redis/Horizon/Reverb/proses jangka panjang. |
| D7 | AI v1 hanya pengajuan lewat chat (P1). Asisten kebijakan/RAG adalah P2. |
| D8 | Notifikasi memakai tabel `notifications` bawaan Laravel. Tanpa tabel delivery-log atau preferensi. |
| D9 | **[ASUMSI] menunggu tanda tangan owner:** cuti tahunan 6 hari pada 3 bulan, 12 hari pada setiap ulang tahun kerja ke-12 bulan dan seterusnya, entri kedaluwarsa sebelum pemberian baru, tanpa carry-over; sakit dan izin terlambat tidak memotong saldo. |
| D10 | Setiap Action diuji untuk happy path, validasi, otorisasi, dan edge case. Aturan kritis (ledger, hari kerja, transisi status, tumpang tindih) diuji menyeluruh; operasi CRUD/Filament mendapat smoke test. |
| D11 | Sinkronisasi libur dari API opsional dan manual saja (Artisan/tombol admin), tidak dijadwalkan, tidak menimpa baris manual, tanpa data pribadi. Kalender manual tetap sumber kebenaran. |
| D12 | Simpan UTC, tampilkan dari `config('app.display_timezone')`. Tidak ada string zona waktu hard-code di kode domain. |
| D13 | Seeder super admin demo hanya di `local`/`testing`. Produksi memakai perintah Artisan eksplisit; tidak ada password produksi hard-code. |
