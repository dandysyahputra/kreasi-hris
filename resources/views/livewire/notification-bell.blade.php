<div wire:poll.30s class="relative" x-data="{ open: false }" @keydown.escape.window="if (open) { open = false; $refs.trigger.focus() }">
    <button
        type="button"
        x-ref="trigger"
        class="relative inline-flex items-center rounded-md p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600"
        aria-label="Notifikasi"
        aria-controls="notification-panel"
        x-bind:aria-expanded="open.toString()"
        @click="open = !open"
    >
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>
        @if ($this->unreadCount > 0)
            <span class="absolute -right-1 -top-1 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-white">
                {{ $this->unreadCount }}
            </span>
        @endif
    </button>

    <div
        id="notification-panel"
        x-cloak
        x-show="open"
        @click.outside="open = false"
        class="fixed inset-x-4 top-20 z-50 rounded-lg border border-slate-200 bg-white shadow-lg sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:mt-2 sm:w-80"
    >
        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
            <p class="text-sm font-semibold text-slate-900">Notifikasi</p>
            <button
                type="button"
                wire:click="markAllAsRead"
                class="text-xs font-medium text-indigo-700 hover:text-indigo-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 rounded"
            >
                Tandai semua dibaca
            </button>
        </div>

        <div class="max-h-96 overflow-y-auto">
            @forelse ($this->notifications as $notification)
                @php($data = is_array($notification->data) ? $notification->data : [])
                <div class="border-b border-slate-100 px-4 py-3 last:border-b-0 {{ $notification->read_at === null ? 'bg-indigo-50/40' : '' }}">
                    <p class="text-sm font-medium text-slate-900">{{ $data['title'] ?? 'Notifikasi' }}</p>
                    <p class="mt-1 text-xs text-slate-600">{{ $data['message'] ?? '' }}</p>
                    <div class="mt-2 flex items-center justify-between gap-2">
                        @if (! empty($data['url']))
                            <a href="{{ $data['url'] }}" class="text-xs font-medium text-indigo-700 hover:text-indigo-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 rounded">
                                Lihat pengajuan
                            </a>
                        @else
                            <span></span>
                        @endif
                        @if ($notification->read_at === null)
                            <button
                                type="button"
                                wire:click="markAsRead('{{ $notification->id }}')"
                                class="text-xs text-slate-500 hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 rounded"
                            >
                                Tandai dibaca
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-4 py-6 text-center text-sm text-slate-500">Belum ada notifikasi.</p>
            @endforelse
        </div>
    </div>
</div>
