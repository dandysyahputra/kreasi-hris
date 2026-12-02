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
            <input
                id="password"
                type="password"
                wire:model="password"
                autocomplete="current-password"
                class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
            >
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
