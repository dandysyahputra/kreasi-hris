<x-filament-panels::page>
    <section class="admin-dashboard" aria-labelledby="admin-dashboard-title">
        <div class="dslabs-admin-heading">
            <p class="dslabs-admin-eyebrow">Pengaturan Sistem</p>
            <h1 id="admin-dashboard-title">Administrasi HR</h1>
            <p>Kelola karyawan, aturan pengajuan, saldo, dan laporan.</p>
        </div>

        <div class="admin-dashboard-links">
            <a href="/admin/employees" class="admin-dashboard-link-card">
                <strong>Karyawan</strong>
                <span>Kelola profil, tanggal masuk, atasan, dan status aktif.</span>
            </a>
            <a href="/admin/users" class="admin-dashboard-link-card">
                <strong>Akun</strong>
                <span>Buat akun, atur peran, dan reset kata sandi.</span>
            </a>
            <a href="/admin/leave-types" class="admin-dashboard-link-card">
                <strong>Jenis Pengajuan</strong>
                <span>Atur kuota, lampiran, dan metode hitung hari.</span>
            </a>
            <a href="/admin/holidays" class="admin-dashboard-link-card">
                <strong>Hari Libur</strong>
                <span>Kelola kalender nasional dan cuti bersama.</span>
            </a>
            <a href="/admin/leave-entitlement-rules" class="admin-dashboard-link-card">
                <strong>Aturan Hak Cuti</strong>
                <span>Atur hak tahunan berdasarkan masa kerja.</span>
            </a>
            <a href="/admin/correct-leave-balance" class="admin-dashboard-link-card">
                <strong>Koreksi Saldo</strong>
                <span>Lakukan penyesuaian ledger dengan alasan audit.</span>
            </a>
            <a href="/admin/leave-balance-entries" class="admin-dashboard-link-card">
                <strong>Riwayat Saldo</strong>
                <span>Tinjau pemberian, pemakaian, koreksi, dan pembalikan.</span>
            </a>
            <a href="/admin/audit-logs" class="admin-dashboard-link-card">
                <strong>Audit Log</strong>
                <span>Telusuri perubahan pengajuan, saldo, dan konfigurasi.</span>
            </a>
        </div>
    </section>
</x-filament-panels::page>
