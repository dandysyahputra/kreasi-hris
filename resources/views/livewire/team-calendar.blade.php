<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-indigo-700">Kalender Cuti Tim</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Pengajuan Tim</h1>
        </div>
        <label class="block">
            <span class="block text-sm font-medium text-slate-800">Bulan</span>
            <input
                type="month"
                wire:model.live="month"
                class="mt-2 min-h-11 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
            >
        </label>
    </div>

    @if ($this->entries() === [])
        <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center">
            <p class="font-medium text-slate-900">Tidak ada pengajuan tim</p>
            <p class="mt-1 text-sm text-slate-600">Belum ada pengajuan diajukan atau disetujui pada bulan ini.</p>
        </div>
    @else
        <ul role="list" class="mt-6 divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200">
            @foreach ($this->entries() as $entry)
                <li class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-semibold text-slate-900">{{ $entry['employeeName'] }}</p>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $entry['leaveTypeName'] }} · {{ $entry['startDate'] }}–{{ $entry['endDate'] }}
                        </p>
                    </div>
                    <span class="inline-flex w-fit rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                        {{ $entry['status'] }}
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
