<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    @if ($notFound || $request === [])
        <h1 class="text-2xl font-semibold tracking-tight text-balance">Pengajuan Tidak Ditemukan</h1>
        <p class="mt-3 text-sm text-slate-600">
            Pengajuan tidak ditemukan atau Anda tidak memiliki akses untuk melihatnya.
        </p>
        <a
            href="{{ route('leave-requests.index') }}"
            class="mt-5 inline-flex items-center rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
        >
            Kembali ke Pengajuan Saya
        </a>
    @else
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-balance">Detail Pengajuan</h1>
                <p class="mt-2 text-sm text-slate-600">Pengajuan #{{ $request['id'] }}</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium {{ $request['statusValue'] === 'approved' ? 'text-emerald-700' : ($request['statusValue'] === 'rejected' ? 'text-red-700' : ($request['statusValue'] === 'cancelled' ? 'text-indigo-700' : 'text-slate-600')) }}">
                {{ $request['statusLabel'] }}
            </span>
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

        <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-slate-500">Karyawan</dt>
                <dd class="mt-1 font-medium break-words">{{ $request['employeeName'] }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Atasan Penyetuju</dt>
                <dd class="mt-1 font-medium break-words">{{ $approverName }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Jenis Pengajuan</dt>
                <dd class="mt-1 font-medium break-words">{{ $request['leaveTypeName'] }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Jumlah</dt>
                <dd class="mt-1 font-medium tabular-nums">{{ $request['daysLabel'] }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Tanggal Mulai</dt>
                <dd class="mt-1 font-medium tabular-nums">{{ $request['startDate'] }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Tanggal Selesai</dt>
                <dd class="mt-1 font-medium tabular-nums">{{ $request['endDate'] }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-slate-500">Alasan</dt>
                <dd class="mt-1 whitespace-pre-wrap break-words">{{ $request['reason'] }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-slate-500">Diajukan Pada</dt>
                <dd class="mt-1 font-medium">{{ $request['submittedAt'] }}</dd>
            </div>
        </dl>

        @if ($request['attachmentDocumentId'] !== null)
            <div class="mt-6 rounded-lg border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Lampiran</p>
                <a
                    href="{{ route('documents.show', ['document' => $request['attachmentDocumentId']]) }}"
                    class="mt-1 inline-flex items-center text-sm font-medium text-indigo-700 hover:text-indigo-900 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                >
                    Unduh Lampiran
                </a>
            </div>
        @endif

        @if ($canCancel)
            <div
                x-data="{ open: false }"
                @keydown.escape.window="open = false"
                class="mt-6 border-t border-slate-200 pt-6"
            >
                <button
                    type="button"
                    @click="open = true"
                    class="rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 transition-colors hover:bg-red-50 focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2"
                >
                    Batalkan Pengajuan
                </button>

                <div
                    x-show="open"
                    style="display: none"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 px-4 py-8"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="cancel-title"
                >
                    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl" @click.outside="open = false">
                        <h2 id="cancel-title" class="text-lg font-semibold text-slate-900">Konfirmasi Pembatalan</h2>
                        <p class="mt-2 text-sm text-slate-600">Pembatalan akan dicatat dalam riwayat pengajuan.</p>

                        <div class="mt-4 grid gap-4">
                            <div>
                                <label for="cancelReason" class="block text-sm font-medium text-slate-800">Alasan Pembatalan</label>
                                <textarea
                                    id="cancelReason"
                                    rows="3"
                                    wire:model="cancelReason"
                                    class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                                ></textarea>
                                @error('cancelReason')
                                    <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                                @enderror
                            </div>

                            @if ($requiresOnBehalfNote)
                                <div>
                                    <label for="confirmationNote" class="block text-sm font-medium text-slate-800">Catatan Konfirmasi Atasan</label>
                                    <textarea
                                        id="confirmationNote"
                                        rows="3"
                                        wire:model="confirmationNote"
                                        class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                                    ></textarea>
                                    @error('confirmationNote')
                                        <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif
                        </div>

                        <div class="mt-6 flex flex-wrap justify-end gap-3">
                            <button
                                type="button"
                                @click="open = false"
                                class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                            >
                                Tutup
                            </button>
                            <button
                                type="button"
                                wire:click="cancel"
                                wire:loading.attr="disabled"
                                class="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-red-800 focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                            >
                                <span wire:loading.remove>Ya, Batalkan</span>
                                <span wire:loading>Memproses…</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <h2 class="mt-8 text-sm font-semibold uppercase tracking-wider text-slate-900">Riwayat Keputusan</h2>

        @if (empty($decisions))
            <p class="mt-2 text-sm text-slate-500">Belum ada keputusan pengajuan ini.</p>
        @else
            <div class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[32rem] divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Tanggal</th>
                            <th class="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Tindakan</th>
                            <th class="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Oleh</th>
                            <th class="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Alasan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($decisions as $decision)
                            <tr>
                                <td class="px-3 py-3 tabular-nums">{{ $decision['decidedAt'] }}</td>
                                <td class="px-3 py-3 font-medium {{ $decision['decisionValue'] === 'approved' ? 'text-emerald-700' : ($decision['decisionValue'] === 'rejected' ? 'text-red-700' : 'text-indigo-700') }}">
                                    {{ $decision['actionLabel'] }}
                                </td>
                                <td class="px-3 py-3">{{ $decision['actorName'] }}</td>
                                <td class="px-3 py-3">{{ $decision['reason'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif
</section>
