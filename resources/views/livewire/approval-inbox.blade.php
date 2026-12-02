<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <h1 class="text-2xl font-semibold tracking-tight text-balance">Persetujuan</h1>

    <p class="mt-2 text-sm text-slate-600">
        Daftar pengajuan cuti/izin yang menunggu keputusan Anda.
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

    @if (empty($this->pendingRequests))
        <p class="mt-6 text-slate-500 text-sm">Tidak ada pengajuan yang menunggu keputusan Anda.</p>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->pendingRequests as $req)
                <div class="rounded-2xl border border-slate-200 p-4 shadow-sm hover:border-indigo-300 transition-colors">
                    <p class="font-medium text-slate-900">{{ $req->employeeName }}</p>
                    <p class="text-xs text-slate-500">Jenis: {{ $req->leaveTypeName }}</p>

                    <p class="mt-2 text-sm text-slate-600">
                        <span class="font-medium">Mulai:</span> {{ $req->startDate->format('Y-m-d') }} · <span class="font-medium">Selesai:</span> {{ $req->endDate->format('Y-m-d') }}
                    </p>
                    <p class="mt-2 text-sm font-medium tabular-nums">{{ number_format($req->days, 2) }} hari</p>
                    <p class="mt-1 text-xs text-slate-500">Alasan: {{ $req->reason }}</p>

                    <div class="mt-4 flex items-center gap-2">
                        <button wire:click="openAction({{ $req->id }}, 'approve')" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-medium text-white shadow-sm transition-colors hover:bg-emerald-800 focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                            Setujui
                        </button>
                        <button wire:click="openAction({{ $req->id }}, 'reject')" class="rounded-lg bg-red-700 px-3 py-1.5 text-xs font-medium text-white shadow-sm transition-colors hover:bg-red-800 focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2">
                            Tolak
                        </button>
                        <button wire:click="openAction({{ $req->id }}, 'cancel')" class="rounded-lg bg-slate-600 px-3 py-1.5 text-xs font-medium text-white shadow-sm transition-colors hover:bg-slate-700 focus-visible:ring-2 focus-visible:ring-slate-500 focus-visible:ring-offset-2">
                            Batalkan
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($selectedRequestId !== null)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-semibold text-slate-900">
                    @switch($actionType)
                        @case('approve')
                            Konfirmasi Setujui
                            @break
                        @case('reject')
                            Alasan Penolakan
                            @break
                        @case('cancel')
                            Konfirmasi Pembatalan
                            @break
                        @default
                            Konfirmasi
                    @endswitch
                </h2>

                <p class="mt-1 text-sm text-slate-600">
                    Pengajuan #{{ $selectedRequestId }}
                </p>

                @if ($actionType === 'reject')
                    <div class="mt-4">
                        <label for="reason" class="block text-sm font-medium text-slate-800">Alasan <span class="text-red-700">(wajib)</span></label>
                        <textarea
                            id="reason"
                            rows="3"
                            wire:model="reason"
                            class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                            placeholder="Tuliskan alasan penolakan…"
                        ></textarea>
                    </div>
                @elseif ($actionType === 'cancel')
                    <div class="mt-4">
                        <label for="reason" class="block text-sm font-medium text-slate-800">Alasan Pembatalan <span class="text-red-700">(wajib)</span></label>
                        <textarea
                            id="reason"
                            rows="3"
                            wire:model="reason"
                            class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                            placeholder="Tuliskan alasan pembatalan…"
                        ></textarea>
                    </div>
                @else
                    <p class="mt-4 text-sm text-slate-700">Apakah Anda yakin ingin menyetujui pengajuan ini?</p>
                @endif

                @if ($actionType !== 'approve' || $selectedRequestId !== null)
                    <div class="mt-4">
                        <label for="confirmationNote" class="block text-sm font-medium text-slate-800">
                            Catatan Konfirmasi Atasan
                            @if ($actionType !== 'approve')
                                <span class="text-red-700">(opsional)</span>
                            @endif
                        </label>
                        <textarea
                            id="confirmationNote"
                            rows="3"
                            wire:model="confirmationNote"
                            class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                            placeholder="Jika Anda memproses atas nama atasan, tuliskan siapa yang dihubungi dan lewat kanal apa…"
                        ></textarea>
                    </div>
                @endif

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button wire:click="closeAction" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">
                        Batal
                    </button>
                    <button wire:click="submitAction" class="rounded-lg {{ $actionType === 'approve' ? 'bg-emerald-700 hover:bg-emerald-800' : ($actionType === 'reject' ? 'bg-red-700 hover:bg-red-800' : 'bg-slate-600 hover:bg-slate-700') }} px-4 py-2 text-sm font-medium text-white shadow-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">
                        {{ $actionType === 'approve' ? 'Ya, Setujui' : ($actionType === 'reject' ? 'Ya, Tolak' : 'Ya, Batalkan') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</section>