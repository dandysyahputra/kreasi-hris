<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <h1 class="text-2xl font-semibold tracking-tight text-balance">Pengajuan Saya</h1>

    <p class="mt-2 text-sm text-slate-600">
        Daftar pengajuan cuti/izin Anda.
    </p>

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

    @if (empty($this->requests))
        <p class="mt-6 text-slate-500 text-sm">Anda belum memiliki pengajuan cuti/izin.</p>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->requests as $request)
                <div class="rounded-2xl border border-slate-200 p-4 shadow-sm hover:border-indigo-300 transition-colors">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-medium text-slate-900">{{ $request['employeeName'] }}</p>
                            <p class="text-xs text-slate-500">Jenis: {{ $request['leaveTypeName'] }}</p>
                        </div>
                        <span class="text-xs font-medium {{ $request['statusValue'] === 'approved' ? 'text-emerald-700' : ($request['statusValue'] === 'rejected' ? 'text-red-700' : ($request['statusValue'] === 'cancelled' ? 'text-indigo-700' : 'text-slate-600')) }}">
                            {{ ucfirst($request['statusValue']) }}
                        </span>
                    </div>
                    <p class="mt-2 text-sm text-slate-600">
                        <span class="font-medium">Mulai:</span> {{ $request['startDate'] }} · <span class="font-medium">Selesai:</span> {{ $request['endDate'] }}
                    </p>
                    <p class="mt-2 text-sm text-slate-600">{{ $request['reason'] }}</p>
                    <p class="mt-2 text-sm font-medium tabular-nums">{{ $request['daysLabel'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">Diajukan: {{ $request['submittedAt'] }}</p>
                    @if ($request['canCancel'])
                        <button wire:click="cancel({{ $request['id'] }})" class="mt-2 inline-flex items-center gap-2 rounded-lg bg-indigo-700 px-3 py-1.5 text-xs font-medium text-white shadow-sm transition-colors hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70">
                            <span>Batalkan</span>
                        </button>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</section>