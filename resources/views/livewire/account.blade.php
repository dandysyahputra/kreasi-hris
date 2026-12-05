<div class="mx-auto grid max-w-2xl gap-6">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-2xl font-semibold tracking-tight text-balance">Akun</h1>
        <p class="mt-2 text-sm text-slate-600">Data profil Anda hanya dapat diubah oleh HR.</p>

        <dl class="mt-6 grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium tracking-wide text-slate-500 uppercase">Nama</dt>
                <dd class="mt-1 text-sm text-slate-900">{{ $name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium tracking-wide text-slate-500 uppercase">Email</dt>
                <dd class="mt-1 text-sm text-slate-900">{{ $email }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium tracking-wide text-slate-500 uppercase">Tanggal masuk</dt>
                <dd class="mt-1 text-sm text-slate-900">{{ $joinDate ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium tracking-wide text-slate-500 uppercase">Atasan langsung</dt>
                <dd class="mt-1 text-sm text-slate-900">{{ $approverName }}</dd>
            </div>
        </dl>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="text-lg font-semibold text-slate-900">Ubah kata sandi</h2>

        @if ($status)
            <p role="status" class="mt-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ $status }}</p>
        @endif

        <form wire:submit="changePassword" class="mt-5 grid gap-5" novalidate>
            <div>
                <label for="current_password" class="block text-sm font-medium text-slate-800">Kata sandi saat ini</label>
                <input
                    id="current_password"
                    type="password"
                    wire:model="current_password"
                    autocomplete="current-password"
                    class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                >
                @error('current_password')
                    <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-800">Kata sandi baru</label>
                <input
                    id="password"
                    type="password"
                    wire:model="password"
                    autocomplete="new-password"
                    class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                >
                <p class="mt-2 text-sm text-slate-600">Gunakan minimal 12 karakter, dengan huruf besar, huruf kecil, angka, dan simbol.</p>
                @error('password')
                    <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-800">Konfirmasi kata sandi baru</label>
                <input
                    id="password_confirmation"
                    type="password"
                    wire:model="password_confirmation"
                    autocomplete="new-password"
                    class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                >
            </div>

            <button
                type="submit"
                class="rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
            >
                Simpan kata sandi
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-6 border-t border-slate-200 pt-6">
            @csrf
            <button
                type="submit"
                class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
            >
                Keluar
            </button>
        </form>
    </section>
</div>
