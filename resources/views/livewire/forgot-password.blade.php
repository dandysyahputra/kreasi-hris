<div class="mx-auto max-w-sm rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <h1 class="text-2xl font-semibold tracking-tight text-balance">Atur Ulang Kata Sandi</h1>
    <p class="mt-2 text-sm text-slate-600">Kami akan mengirim tautan atur ulang ke email Anda.</p>

    @if ($status !== null)
        <div role="status" aria-live="polite" class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ $status }}
        </div>
    @endif

    <form wire:submit="sendResetLink" class="mt-6 grid gap-5" novalidate>
        <div>
            <label for="email" class="block text-sm font-medium text-slate-800">Email</label>
            <input
                id="email"
                type="email"
                wire:model="email"
                autocomplete="email"
                class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
            >
            @error('email')
                <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            class="rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
        >
            Kirim Tautan
        </button>
    </form>

    <p class="mt-6 text-sm text-slate-600">
        <a href="{{ route('login') }}" class="font-medium text-indigo-700 hover:text-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">Kembali ke masuk</a>
    </p>
</div>
