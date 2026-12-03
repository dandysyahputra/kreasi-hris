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

    @if ($this->actorRole()->isAdmin() && $this->invalidApproverCount > 0)
        <div role="status" class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            <span class="font-semibold">{{ $this->invalidApproverCount }} pengajuan</span>
            memiliki approver kosong, nonaktif, atau sama dengan pemohon. Gunakan penugasan ulang sebelum diputuskan.
        </div>
    @endif

    @if (empty($this->pendingRequests))
        <div wire:loading.flex wire:target="submitAction,reassignApprover"
            class="mt-6 min-h-28 items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50">
            <span role="status" class="text-sm font-medium text-slate-600">Memproses keputusan…</span>
        </div>
        <div wire:loading.remove wire:target="submitAction,reassignApprover"
            class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center">
            <p class="font-medium text-slate-900">Antrean kosong</p>
            <p class="mt-1 text-sm text-slate-600">Tidak ada pengajuan yang menunggu keputusan Anda.</p>
        </div>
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

                    @if ($req->backupEmployeeId !== null || $req->backupIsApprover)
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <span class="text-xs font-medium text-slate-600">Pengganti:</span>
                            <span class="text-sm font-medium text-slate-900">
                                {{ $req->backupIsApprover ? 'Atasan langsung' : ($req->backupName ?? 'Nama belum tersedia') }}
                            </span>
                            @if ($req->backupStatus !== null)
                                @php($backupStatusLabel = match ($req->backupStatus) {
                                    'accepted' => 'Diterima',
                                    'declined' => 'Ditolak',
                                    default => 'Menunggu',
                                })
                                <span class="inline-flex min-h-7 items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $req->backupStatus === 'declined' ? 'bg-red-50 text-red-800 ring-red-700/30' : ($req->backupStatus === 'accepted' ? 'bg-emerald-50 text-emerald-800 ring-emerald-700/30' : 'bg-amber-50 text-amber-900 ring-amber-700/30') }}">
                                    {{ $backupStatusLabel }}
                                </span>
                            @endif
                        </div>
                    @endif

                    @if ($this->actorRole()->isAdmin())
                        <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <label for="reassignApproverId-{{ $req->id }}" class="block text-xs font-medium text-slate-700">
                                Approver Baru
                            </label>
                            <select
                                id="reassignApproverId-{{ $req->id }}"
                                wire:model="reassignApproverId"
                                class="mt-2 min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                            >
                                <option value="">Pilih approver aktif</option>
                                @foreach ($this->activeEmployees as $employee)
                                    @if ($employee->id !== $req->employeeId)
                                        <option value="{{ $employee->id }}">{{ $employee->name }}</option>
                                    @endif
                                @endforeach
                            </select>

                            <label for="reassignReason-{{ $req->id }}" class="mt-3 block text-xs font-medium text-slate-700">
                                Alasan Penugasan Ulang
                            </label>
                            <textarea
                                id="reassignReason-{{ $req->id }}"
                                rows="2"
                                wire:model="reassignReason"
                                class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                            ></textarea>

                            <button
                                type="button"
                                wire:click="reassignApprover({{ $req->id }})"
                                wire:loading.attr="disabled"
                                wire:target="reassignApprover"
                                class="mt-3 min-h-11 rounded-lg border border-indigo-300 bg-white px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                            >
                                <span wire:loading.remove wire:target="reassignApprover">Ganti Approver</span>
                                <span wire:loading wire:target="reassignApprover">Memproses…</span>
                            </button>
                        </div>
                    @endif

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        @if ($req->backupStatus === 'declined')
                            <button type="button" disabled class="min-h-11 max-w-full rounded-lg border border-red-300 bg-red-50 px-3 py-2 text-left text-xs font-semibold text-red-900">
                                Pengganti menolak. Minta pemohon memilih pengganti lain.
                            </button>
                        @else
                            <button wire:click="openAction({{ $req->id }}, 'approve')" class="min-h-11 rounded-lg bg-emerald-700 px-3 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-emerald-800 focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                Setujui
                            </button>
                        @endif
                        <button wire:click="openAction({{ $req->id }}, 'reject')" class="min-h-11 rounded-lg bg-red-700 px-3 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-red-800 focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2">
                            Tolak
                        </button>
                        <button wire:click="openAction({{ $req->id }}, 'cancel')" class="min-h-11 rounded-lg bg-slate-600 px-3 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-slate-700 focus-visible:ring-2 focus-visible:ring-slate-500 focus-visible:ring-offset-2">
                            Batalkan
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($selectedRequestId !== null)
        <div
            x-data
            @keydown.escape.window="$wire.closeAction()"
            @click.self="$wire.closeAction()"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="approval-action-title"
        >
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h2 id="approval-action-title" class="text-lg font-semibold text-slate-900">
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

                @if ($actionType === 'approve')
                    <div class="mt-4">
                        <label for="reason" class="block text-sm font-medium text-slate-800">
                            Catatan Persetujuan <span class="text-red-700">(wajib, minimal 5 karakter)</span>
                        </label>
                        <textarea
                            id="reason"
                            rows="3"
                            wire:model="reason"
                            minlength="5"
                            class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                            placeholder="Tuliskan pertimbangan persetujuan…"
                        ></textarea>
                    </div>
                @elseif ($actionType === 'reject')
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

                @if ($this->requiresOnBehalfNote)
                    <div class="mt-4">
                        <label for="confirmationNote" class="block text-sm font-medium text-slate-800">
                            Catatan Konfirmasi Atasan <span class="text-red-700">(wajib)</span>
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
                    <button
                        wire:click="submitAction"
                        wire:loading.attr="disabled"
                        wire:target="submitAction"
                        class="min-h-11 rounded-lg {{ $actionType === 'approve' ? 'bg-emerald-700 hover:bg-emerald-800' : ($actionType === 'reject' ? 'bg-red-700 hover:bg-red-800' : 'bg-slate-600 hover:bg-slate-700') }} px-4 py-2 text-sm font-medium text-white shadow-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                    >
                        <span wire:loading.remove wire:target="submitAction">
                            {{ $actionType === 'approve' ? 'Ya, Setujui' : ($actionType === 'reject' ? 'Ya, Tolak' : 'Ya, Batalkan') }}
                        </span>
                        <span wire:loading wire:target="submitAction">Memproses…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</section>