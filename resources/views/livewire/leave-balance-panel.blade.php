<aside class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-label="Saldo Cuti">
    <h2 class="text-sm font-semibold text-slate-900">Saldo Cuti</h2>

    <dl class="mt-4 grid gap-4 text-sm">
        <div>
            <dt class="text-slate-500">Cuti Tahunan</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums text-indigo-700">{{ number_format($this->annualBalance, 2) }} hari</dd>
        </div>

        @if ($this->lateArrivalQuota !== null)
            <div>
                <dt class="text-slate-500">Izin Datang Terlambat – Bulan Ini</dt>
                <dd class="mt-1 font-medium tabular-nums text-slate-900">
                    {{ number_format($this->lateArrivalQuota->quotaRemaining, 0) }}
                    dari
                    {{ number_format($this->lateArrivalQuota->quotaLimit, 0) }}
                    kali tersisa
                </dd>
                <dd class="text-xs text-slate-500 mt-0.5">
                    {{ $this->lateArrivalQuota->periodStart->format('d F Y') }} – {{ $this->lateArrivalQuota->periodEnd->format('d F Y') }}
                </dd>
            </div>
        @endif
    </dl>
</aside>