<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <h1 class="text-2xl font-semibold tracking-tight text-balance">Pengajuan Saya</h1>

    <p class="mt-2 text-sm text-slate-600">
        Daftar pengajuan cuti/izin Anda, terbaru lebih dulu.
    </p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2">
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
        <p class="mt-6 text-sm text-slate-500">Tidak ada pengajuan yang cocok dengan filter.</p>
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
                    <p class="mt-2 text-sm text-slate-600">{{ $request['reason'] }}</p>
                    <p class="mt-2 text-sm font-medium tabular-nums text-slate-900">{{ $request['daysLabel'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">Diajukan: {{ $request['submittedAt'] }}</p>

                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route('leave-requests.show', ['leaveRequest' => $request['id']]) }}"
                            class="inline-flex items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                        >
                            Detail
                        </a>
                        @if ($request['canCancel'])
                            <button
                                wire:click="cancel({{ $request['id'] }})"
                                class="inline-flex items-center rounded-lg bg-indigo-700 px-3 py-1.5 text-xs font-medium text-white shadow-sm transition-colors hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                            >
                                Batalkan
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
