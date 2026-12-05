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
            <span wire:loading.remove wire:target="cancel">Ya, Batalkan</span>
            <span wire:loading wire:target="cancel">Memproses…</span>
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

        @if ($request['backupEmployeeId'] !== null || $request['backupIsApprover'])
            <section class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5" aria-labelledby="backup-detail-title">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <h2 id="backup-detail-title" class="text-sm font-semibold text-slate-900">Pengganti selama cuti</h2>
                        <p class="mt-2 break-words text-sm font-medium text-slate-900">
                            {{ $request['backupIsApprover'] ? 'Atasan langsung menjadi pengganti' : ($request['backupName'] ?? 'Nama pengganti belum tersedia') }}
                        </p>
                        @if ($request['backupStatusLabel'] !== null)
                            <span class="mt-2 inline-flex min-h-7 items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $request['backupStatusValue'] === 'accepted' ? 'bg-emerald-50 text-emerald-800 ring-emerald-700/30' : ($request['backupStatusValue'] === 'declined' ? 'bg-red-50 text-red-800 ring-red-700/30' : 'bg-amber-50 text-amber-900 ring-amber-700/30') }}">
                                {{ $request['backupStatusLabel'] }}
                            </span>
                        @endif
                        @if ($request['handoverNote'] !== null && $request['handoverNote'] !== '')
                            <p class="mt-3 whitespace-pre-wrap break-words text-sm text-slate-700">
                                <span class="font-medium">Catatan serah terima:</span> {{ $request['handoverNote'] }}
                            </p>
                        @endif
                    </div>

                    @if ($canChangeBackup)
                        <button
                            type="button"
                            wire:click="openBackupModal"
                            wire:loading.attr="disabled"
                            wire:target="openBackupModal"
                            class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 transition-colors hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                        >
                            Ganti pengganti
                        </button>
                    @endif
                </div>
            </section>
        @endif

        @if ($backupModalOpen)
            <div
                x-data
                @keydown.escape.window="$wire.closeBackupModal()"
                @click.self="$wire.closeBackupModal()"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 px-4 py-8"
                role="dialog"
                aria-modal="true"
                aria-labelledby="backup-modal-title"
            >
                <div class="my-auto w-full max-w-md rounded-2xl bg-white p-5 shadow-xl sm:p-6">
                    <h2 id="backup-modal-title" class="text-lg font-semibold text-slate-900">Ganti pengganti</h2>
                    <p class="mt-2 text-sm text-slate-600">Pilih pengganti baru dan pastikan catatan serah terima sudah sesuai.</p>

                    <div class="mt-5 grid gap-4">
                        <div>
                            <label for="backupSelection" class="block text-sm font-medium text-slate-800">
                                Pengganti selama cuti <span class="text-red-700">(wajib)</span>
                            </label>
                            <select
                                id="backupSelection"
                                wire:model="backupSelection"
                                class="mt-2 min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                            >
                                <option value="">Pilih pengganti</option>
                                @forelse ($this->eligibleBackups as $backup)
                                    <option value="{{ $backup->id }}">{{ $backup->name }}</option>
                                @empty
                                    <option value="approver">Atasan langsung menjadi pengganti</option>
                                @endforelse
                            </select>
                            @error('backupSelection')
                                <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="handoverNote" class="block text-sm font-medium text-slate-800">
                                Catatan serah terima <span class="font-normal text-slate-600">(opsional)</span>
                            </label>
                            <textarea
                                id="handoverNote"
                                rows="3"
                                maxlength="500"
                                wire:model.live.debounce.300ms="handoverNote"
                                aria-describedby="handover-note-count"
                                class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                            ></textarea>
                            <p id="handover-note-count" aria-live="polite" class="mt-1 text-right text-xs text-slate-600">
                                {{ mb_strlen($handoverNote) }}/500 karakter
                            </p>
                            @error('handoverNote')
                                <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            wire:click="closeBackupModal"
                            class="min-h-11 rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            wire:click="saveBackup"
                            wire:loading.attr="disabled"
                            wire:target="saveBackup"
                            class="min-h-11 rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                        >
                            <span wire:loading.remove wire:target="saveBackup">Konfirmasi perubahan</span>
                            <span wire:loading wire:target="saveBackup">Memproses…</span>
                        </button>
                    </div>
                </div>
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
                                wire:target="cancel"
                                class="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-red-800 focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                            >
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
            <ol class="mt-3 grid gap-3">
                @foreach ($decisions as $decision)
                    <li class="rounded-xl border border-slate-200 bg-white p-4 text-sm">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <p class="font-medium {{ $decision['decisionValue'] === 'approved' ? 'text-emerald-700' : ($decision['decisionValue'] === 'rejected' ? 'text-red-700' : 'text-indigo-700') }}">
                                {{ $decision['actionLabel'] }}
                            </p>
                            <time class="text-xs tabular-nums text-slate-500">{{ $decision['decidedAt'] }}</time>
                        </div>
                        <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs text-slate-500">Oleh</dt>
                                <dd class="mt-1 break-words font-medium text-slate-900">{{ $decision['actorName'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500">{{ $decision['reasonLabel'] }}</dt>
                                <dd class="mt-1 whitespace-pre-wrap break-words text-slate-700">{{ $decision['reason'] }}</dd>
                            </div>
                            @if ($decision['onBehalfOfEmployeeName'] !== null)
                                <div>
                                    <dt class="text-xs text-slate-500">Atas nama atasan</dt>
                                    <dd class="mt-1 break-words text-slate-700">{{ $decision['onBehalfOfEmployeeName'] }}</dd>
                                </div>
                            @endif
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-slate-500">Catatan Konfirmasi Atasan</dt>
                                <dd class="mt-1 whitespace-pre-wrap break-words text-slate-700">{{ $decision['confirmationNote'] }}</dd>
                            </div>
                        </dl>
                    </li>
                @endforeach
            </ol>
        @endif
    @endif
</section>
