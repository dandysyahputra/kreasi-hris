<div class="mx-auto max-w-sm rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <h1 class="text-2xl font-semibold tracking-tight text-balance">Masuk</h1>
    <p class="mt-2 text-sm text-slate-600">Gunakan akun Kreasi Advertising Anda.</p>

    <form wire:submit="authenticate" class="mt-6 grid gap-5" novalidate>
        <div>
            <label for="email" class="block text-sm font-medium text-slate-800">Email</label>
            <input
                id="email"
                type="email"
                wire:model="email"
                autocomplete="username"
                class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
            >
            @error('email')
                <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-800">Kata Sandi</label>
            <div x-data="{ passwordVisible: false }" class="relative mt-2">
                <input
                    id="password"
                    type="password"
                    x-bind:type="passwordVisible ? 'text' : 'password'"
                    wire:model="password"
                    autocomplete="current-password"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 pr-12 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                >
                <button
                    type="button"
                    x-on:click="passwordVisible = !passwordVisible"
                    x-bind:aria-label="passwordVisible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    aria-controls="password"
                    class="absolute right-1 top-1/2 inline-flex min-h-11 min-w-11 -translate-y-1/2 items-center justify-center rounded-md text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                >
                    <svg x-show="!passwordVisible" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12s-3.5 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg x-show="passwordVisible" style="display: none" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.59a2 2 0 0 0 2.83 2.82M9.88 5.09A10.7 10.7 0 0 1 12 4.88c6.25 0 9.75 7.12 9.75 7.12a13.6 13.6 0 0 1-3.3 4.07M6.18 6.18A14.4 14.4 0 0 0 2.25 12s3.5 7.12 9.75 7.12c1.26 0 2.4-.32 3.42-.83" />
                    </svg>
                </button>
            </div>
            @error('password')
                <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input
                type="checkbox"
                wire:model="remember"
                class="h-4 w-4 rounded border-slate-300 text-indigo-700 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
            >
            Ingat saya
        </label>

        <button
            type="submit"
            class="rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
        >
            Masuk
        </button>
    </form>

    <p class="mt-6 text-sm text-slate-600">
        <a href="{{ route('password.request') }}" class="font-medium text-indigo-700 hover:text-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">Lupa kata sandi?</a>
    </p>
</div>
