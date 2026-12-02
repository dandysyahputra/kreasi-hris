<x-layouts.guest title="HRIS Kreasi — Portal Karyawan">
    <div class="grid gap-10 lg:grid-cols-[1.15fr_1fr] lg:items-center">
        <section aria-labelledby="landing-title">
            <p class="text-xs font-semibold tracking-[0.2em] text-indigo-700 uppercase">HRIS Kreasi</p>
            <h1 id="landing-title" class="mt-3 text-3xl font-semibold tracking-tight text-balance text-slate-900 sm:text-4xl">
                Satu tempat untuk pengajuan dan persetujuan karyawan.
            </h1>
            <p class="mt-4 max-w-xl text-base text-slate-600">
                Ajukan cuti, izin, dan sakit, lalu pantau status persetujuan tanpa berpindah aplikasi.
            </p>
        </section>

        <section aria-labelledby="landing-access-title" class="grid gap-3">
            <h2 id="landing-access-title" class="sr-only">Pilih jalur masuk</h2>

            <a
                href="{{ route('login') }}"
                class="group flex min-h-24 items-start justify-between gap-4 rounded-2xl bg-indigo-700 p-5 text-white shadow-sm transition-colors hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 sm:p-6"
            >
                <span>
                    <span class="block text-base font-semibold">Masuk Portal Karyawan</span>
                    <span class="mt-1 block text-sm text-indigo-100">Ajukan cuti dan izin, lalu pantau status persetujuan.</span>
                </span>
                <svg aria-hidden="true" class="mt-1 h-5 w-5 shrink-0 text-indigo-200 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path d="M5 12h14m-5-5 5 5-5 5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </a>

            <a
                href="{{ route('filament.admin.auth.login') }}"
                class="group flex min-h-24 items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 text-slate-900 shadow-sm transition-colors hover:border-slate-300 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 sm:p-6"
            >
                <span>
                    <span class="block text-base font-semibold">Masuk Panel Admin</span>
                    <span class="mt-1 block text-sm text-slate-600">Kelola pengajuan, saldo cuti, dan data karyawan.</span>
                </span>
                <svg aria-hidden="true" class="mt-1 h-5 w-5 shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path d="M5 12h14m-5-5 5 5-5 5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </a>
        </section>
    </div>
</x-layouts.guest>
