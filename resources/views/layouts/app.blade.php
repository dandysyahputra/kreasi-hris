<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f8fafc">

        <title>@yield('title', config('app.name', 'HRIS Kreasi'))</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif

        @stack('styles')
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-slate-900 focus:px-4 focus:py-2 focus:text-white">
            Lewati ke konten utama
        </a>

        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4 sm:px-6">
                <a href="{{ url('/') }}" class="font-semibold tracking-tight text-slate-900 hover:text-indigo-700 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">
                    HRIS Kreasi
                </a>
                @auth
                    <span class="text-sm text-slate-600">{{ Auth::user()->name }}</span>
                @endauth
            </div>
        </header>

        <main id="main-content" tabindex="-1" class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-10">
            {{ $slot }}
        </main>

        @stack('scripts')
    </body>
</html>
