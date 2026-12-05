@props(['title' => null, 'fullBleed' => false])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f8fafc">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}">

        <title>{{ $title ?? config('app.name', 'HRIS Kreasi') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif

        @livewireStyles

        @stack('styles')
    </head>
    <body class="flex min-h-screen min-h-dvh flex-col bg-slate-50 font-sans text-slate-900 antialiased">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-slate-900 focus:px-4 focus:py-2 focus:text-white">
            Lewati ke konten utama
        </a>

        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-4 sm:px-6">
                <a href="{{ url('/') }}" class="font-semibold tracking-tight text-slate-900 hover:text-indigo-700 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">
                    HRIS Kreasi
                </a>
                <span class="text-xs font-medium tracking-wide text-slate-500 uppercase">Portal Karyawan</span>
            </div>
        </header>

        {{-- flex-1 mengisi sisa tinggi layar; flex-col + justify-center memusatkan isi secara vertikal --}}
        <main
            id="main-content"
            tabindex="-1"
            @class([
                'mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center px-4 py-8 sm:px-6 sm:py-12' => ! $fullBleed,
                'relative isolate flex w-full flex-1 flex-col' => $fullBleed,
            ])
        >
            {{ $slot }}
        </main>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto max-w-5xl px-4 py-4 text-center text-xs text-slate-500 sm:px-6">
                &copy; {{ date('Y') }} Kreasi Advertising
            </div>
        </footer>

        @livewireScripts

        @stack('scripts')
    </body>
</html>
