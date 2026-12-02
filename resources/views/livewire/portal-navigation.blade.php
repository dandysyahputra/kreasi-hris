<div>
<aside id="portal-sidebar" class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-slate-200 bg-white lg:flex">
    <div class="flex h-16 shrink-0 items-center border-b border-slate-200 px-5">
        <a href="{{ route('portal.dashboard') }}" class="rounded font-semibold tracking-tight text-slate-900 hover:text-indigo-700 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">
            HRIS Kreasi
        </a>
    </div>

    <nav aria-label="Navigasi utama" class="flex-1 overflow-y-auto px-3 py-4">
        <ul class="grid gap-1">
            @foreach ($this->items as $item)
                <li>
                    <a
                        href="{{ $item['href'] }}"
                        @if ($item['active']) aria-current="page" @endif
                        @class([
                            'flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2',
                            'bg-indigo-50 text-indigo-700' => $item['active'],
                            'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! $item['active'],
                        ])
                    >
                        <x-portal.icon :path="$item['icon']" />
                        {{ $item['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    @if ($userName !== null)
        <div class="shrink-0 border-t border-slate-200 p-3">
            <div class="rounded-xl bg-slate-50 p-3">
                <div class="flex items-center gap-3">
                    <span aria-hidden="true" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-semibold text-indigo-700">
                        {{ mb_strtoupper(mb_substr($userName, 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $userName }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $roleLabel }}</p>
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-between gap-2">
                    <a href="{{ route('account.show') }}" class="rounded text-xs font-medium text-indigo-700 hover:text-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">
                        Lihat akun
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded text-xs font-medium text-slate-600 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</aside>

<nav id="portal-bottom-nav" aria-label="Navigasi portal" class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden">
    <div class="mx-auto flex max-w-5xl items-stretch justify-around gap-1 px-2 py-1.5">
        @foreach ($this->items as $item)
            @continue(! $item['showInMobile'])

            <a
                href="{{ $item['href'] }}"
                @if ($item['active']) aria-current="page" @endif
                @class([
                    'flex min-h-14 min-w-11 flex-col items-center justify-center gap-1 rounded-lg px-1.5 py-1.5 text-[10px] font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2',
                    'bg-indigo-50 text-indigo-700' => $item['active'],
                    'text-slate-500 hover:bg-slate-50 hover:text-slate-900' => ! $item['active'],
                ])
            >
                <x-portal.icon :path="$item['icon']" />
                <span class="whitespace-nowrap">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
</div>
