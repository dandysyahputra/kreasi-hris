<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <h1 class="text-2xl font-semibold tracking-tight text-balance">Pengajuan Saya</h1>

    <p class="mt-2 text-sm text-slate-600">
        Daftar pengajuan cuti/izin Anda, terbaru lebih dulu.
    </p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="searchFilter" class="block text-sm font-medium text-slate-800">Cari</label>
            <input
                id="searchFilter"
                type="search"
                wire:model.live.debounce.300ms="searchFilter"
                placeholder="Nomor atau jenis pengajuan"
                class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
            >
        </div>

        <div>
            <label for="leaveTypeFilter" class="block text-sm font-medium text-slate-800">Jenis</label>
            <select
                id="leaveTypeFilter"
                wire:model.live="leaveTypeFilter"
                class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
            >
                <option value="">Semua jenis</option>
                @foreach ($this->leaveTypeOptions as $leaveType)
                    <option value="{{ $leaveType['id'] }}">{{ $leaveType['name'] }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="statusFilter" class="block text-sm font-medium text-slate-800">Status</label>
            <select
                id="statusFilter"
                wire:model.live="statusFilter"
                class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
            >
                @foreach ($this->statusOptions as $option)
                    <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="yearFilter" class="block text-sm font-medium text-slate-800">Tahun</label>
            <select
                id="yearFilter"
                wire:model.live="yearFilter"
                class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
            >
                <option value="">Semua tahun</option>
                @foreach ($this->yearOptions as $year)
                    <option value="{{ $year }}">{{ $year }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if ($formError !== null)
        <div role="alert" aria-live="polite" class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $formError }}
        </div>
    @endif

    @if ($successMessage !== null)
        <div role="status" aria-live="polite" class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ $successMessage }}
        </div>
    @endif

    @if ($this->requests->isEmpty())
        <div wire:loading.flex wire:target="statusFilter,yearFilter,searchFilter,leaveTypeFilter,gotoPage"
            class="mt-6 min-h-28 items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50">
            <span role="status" class="text-sm font-medium text-slate-600">Memuat pengajuan…</span>
        </div>
        <div wire:loading.remove wire:target="statusFilter,yearFilter,searchFilter,leaveTypeFilter,gotoPage"
            class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center">
            <p class="font-medium text-slate-900">Belum ada pengajuan yang cocok</p>
            <p class="mt-1 text-sm text-slate-600">Ubah filter atau buat pengajuan baru.</p>
            <a href="{{ route('leave-requests.create') }}"
                class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">
                Buat Pengajuan
            </a>
        </div>
    @else
        <p class="mt-4 text-xs text-slate-500">
            Menampilkan {{ $this->requests->firstItem() }}–{{ $this->requests->lastItem() }} dari {{ $this->requests->total() }} pengajuan.
        </p>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->requests as $request)
                <article class="rounded-2xl border border-slate-200 p-4 shadow-sm transition-colors hover:border-indigo-300">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-medium text-slate-900">{{ $request['leaveTypeName'] }}</p>
                            <p class="text-xs text-slate-500">{{ $request['employeeName'] }}</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium {{ $request['statusValue'] === 'approved' ? 'text-emerald-700' : ($request['statusValue'] === 'rejected' ? 'text-red-700' : ($request['statusValue'] === 'cancelled' ? 'text-indigo-700' : 'text-slate-600')) }}">
                            {{ $request['statusLabel'] }}
                        </span>
                    </div>

                    <p class="mt-3 text-sm text-slate-600">
                        <span class="font-medium">Mulai:</span> {{ $request['startDate'] }} · <span class="font-medium">Selesai:</span> {{ $request['endDate'] }}
                    </p>
                    <p class="mt-2 text-sm font-medium tabular-nums text-slate-900">{{ $request['daysLabel'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">Diajukan: {{ $request['submittedAt'] }}</p>
                    @if ($request['latestDecisionLabel'] !== null)
                        <div class="mt-3 rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
                            <p class="font-semibold text-slate-900">{{ $request['latestDecisionLabel'] }}</p>
                            <p class="mt-1">
                                Oleh {{ $request['latestDecisionActorName'] ?? 'Tidak tersedia' }}
                                pada {{ $request['latestDecisionAt'] }}
                            </p>
                            @if ($request['latestDecisionReason'] !== null)
                                <p class="mt-2 whitespace-pre-wrap break-words">
                                    Catatan: {{ $request['latestDecisionReason'] }}
                                </p>
                            @endif
                        </div>
                    @elseif (! $request['isDraft'])
                        <p class="mt-2 text-xs text-slate-500">Belum ada keputusan.</p>
                    @endif

                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        @if ($request['isDraft'])
                            <a
                                href="{{ route('leave-requests.draft', ['draft' => $request['id']]) }}"
                                class="inline-flex items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                            >
                                Edit Draft
                            </a>
                        @else
                            <a
                                href="{{ route('leave-requests.show', ['leaveRequest' => $request['id']]) }}"
                                class="inline-flex items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                            >
                                Detail
                            </a>
                        @endif
                        @if ($request['canCancel'])
                            <button
                                wire:click="cancel({{ $request['id'] }})"
                                wire:loading.attr="disabled"
                                wire:target="cancel"
                                class="inline-flex min-h-11 items-center rounded-lg bg-indigo-700 px-3 py-1.5 text-xs font-medium text-white shadow-sm transition-colors hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                            >
                                <span wire:loading.remove wire:target="cancel">Batalkan</span>
                                <span wire:loading wire:target="cancel">Memproses…</span>
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6 border-t border-slate-200 pt-4">
            {{ $this->requests->links() }}
        </div>
    @endif
</section>
