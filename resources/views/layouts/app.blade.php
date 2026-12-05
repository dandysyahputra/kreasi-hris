<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-pt-20">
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
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-slate-900 focus:px-4 focus:py-2 focus:text-white">
            Lewati ke konten utama
        </a>
        <livewire:portal-navigation />

        <div class="lg:pl-64">
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
                <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                    <a href="{{ route('portal.dashboard') }}" class="rounded font-semibold tracking-tight text-slate-900 hover:text-indigo-700 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 lg:hidden">
                        HRIS Kreasi
                    </a>

                    <div class="ml-auto flex items-center gap-2">
                        <livewire:notification-bell />

                        @auth
                            <a
                                href="{{ route('account.show') }}"
                                aria-label="Buka akun {{ Auth::user()->name }}"
                                class="flex items-center gap-2 rounded-lg px-1.5 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                            >
                                <span class="hidden max-w-40 truncate sm:inline">{{ Auth::user()->name }}</span>
                                <span aria-hidden="true" class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-indigo-100 text-sm font-semibold text-indigo-700">
                                    {{ mb_strtoupper(mb_substr((string) Auth::user()->name, 0, 1)) }}
                                </span>
                            </a>
                        @endauth
                    </div>
                </div>
            </header>

            <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-6xl px-4 py-6 pb-28 sm:px-6 lg:px-8 lg:py-10 lg:pb-12">
                {{ $slot }}
            </main>
        </div>

        <div
            wire:loading.flex
            role="status"
            aria-live="polite"
            class="fixed bottom-20 left-1/2 z-[60] hidden -translate-x-1/2 items-center rounded-full bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-lg lg:bottom-6"
        >
            Memproses…
        </div>

        @livewireScripts

        @stack('scripts')
    </body>
</html>
