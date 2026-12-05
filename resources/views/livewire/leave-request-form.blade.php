<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-2xl font-semibold tracking-tight text-balance">Pengajuan Cuti</h1>
        <p class="mt-2 text-sm text-slate-600">
            Ajukan cuti atau izin. Jumlah hari dihitung otomatis berdasarkan jenis pengajuan dan kalender libur.
        </p>

        @if ($employeeName !== '')
            <p class="mt-4 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-700">
                Karyawan: <span class="font-medium">{{ $employeeName }}</span>
            </p>
        @endif


        @if ($successMessage !== null)
            <div role="status" aria-live="polite" class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ $successMessage }}
            </div>
        @endif

        @if ($formError !== null)
            <div role="alert" aria-live="polite" class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ $formError }}
            </div>
        @endif

        <div wire:loading.flex wire:target="save,saveDraft,submitDraft,deleteDraft"
            role="status" aria-live="polite"
            class="mt-4 min-h-11 items-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm font-medium text-indigo-800">
            Memproses pengajuan…
        </div>

        <form wire:submit="save" class="mt-6 grid gap-5" novalidate>
            <div>
                <label for="leaveTypeId" class="block text-sm font-medium text-slate-800">Jenis Pengajuan</label>
                <select
                    id="leaveTypeId"
                    wire:model.live="leaveTypeId"
                    autocomplete="off"
                    class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                >
                    <option value="">Pilih jenis pengajuan…</option>
                    @foreach ($this->leaveTypes as $leaveType)
                        <option value="{{ $leaveType->id }}">{{ $leaveType->name }}</option>
                    @endforeach
                </select>
                @error('leaveTypeId')
                    <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                @enderror

                @if ($this->selectedType !== null)
                    <p class="mt-2 text-xs text-slate-600">
                        Satuan: {{ $this->selectedUnitLabel }} · Perhitungan: {{ $this->selectedDayCountLabel }} · Lampiran: {{ $this->selectedAttachmentLabel }}
                        @if ($this->selectedType->minNoticeDays > 0)
                            · Pengajuan minimal H-{{ $this->selectedType->minNoticeDays }}
                        @endif
                        @if ($this->selectedType->minTenureMonths !== null && $this->selectedType->minTenureMonths > 0)
                            · Masa kerja minimal {{ $this->selectedType->minTenureMonths }} bulan
                        @endif
                    </p>
                @endif
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="startDate" class="block text-sm font-medium text-slate-800">Tanggal Mulai</label>
                    <input
                        id="startDate"
                        type="date"
                        wire:model.live="startDate"
                        autocomplete="off"
                        class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                    >
                    @error('startDate')
                        <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="endDate" class="block text-sm font-medium text-slate-800">Tanggal Selesai</label>
                    <input
                        id="endDate"
                        type="date"
                        wire:model.live="endDate"
                        autocomplete="off"
                        class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                    >
                    @error('endDate')
                        <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if ($this->selectedType?->requiresBackup)
                <div class="grid gap-5">
                    <div>
                        <label for="backupSelection" class="block text-sm font-medium text-slate-800">
                            Pengganti selama cuti <span class="text-red-700">(wajib)</span>
                        </label>
                        <select
                            id="backupSelection"
                            wire:model.live="backupSelection"
                            aria-describedby="backup-selection-help"
                            class="mt-2 min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                        >
                            <option value="">Pilih pengganti</option>
                            @forelse ($this->eligibleBackups as $backup)
                                <option value="{{ $backup->id }}">{{ $backup->name }}</option>
                            @empty
                                <option value="approver">Atasan langsung menjadi pengganti</option>
                            @endforelse
                        </select>
                        <p id="backup-selection-help" class="mt-2 text-sm text-slate-600">
                            @if ($this->eligibleBackups === [])
                                Tidak ada rekan kerja yang memenuhi syarat untuk tanggal ini. Atasan langsung akan menjadi pengganti Anda.
                            @else
                                Pilih rekan kerja yang akan menerima serah terima selama Anda cuti.
                            @endif
                        </p>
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
                            class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                        ></textarea>
                        <p id="handover-note-count" aria-live="polite" class="mt-1 text-right text-xs text-slate-600">
                            {{ mb_strlen($handoverNote) }}/500 karakter
                        </p>
                        @error('handoverNote')
                            <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            @endif

            @if ($this->selectedType !== null && $this->selectedType->requiresArrivalTime)
                <div>
                    <label for="arrivalTime" class="block text-sm font-medium text-slate-800">
                        Jam Tiba <span class="text-red-700">(wajib)</span>
                    </label>
                    <input
                        id="arrivalTime"
                        type="time"
                        wire:model.live="arrivalTime"
                        autocomplete="off"
                        @if ($this->selectedType->latestArrivalTime !== null)
                            max="{{ substr($this->selectedType->latestArrivalTime, 0, 5) }}"
                        @endif
                        class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                    >
                    @if ($this->selectedType->latestArrivalTime !== null)
                        <p class="mt-2 text-xs text-slate-500">Paling lambat {{ substr($this->selectedType->latestArrivalTime, 0, 5) }}.</p>
                    @endif
                    @error('arrivalTime')
                        <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div>
                <label for="reason" class="block text-sm font-medium text-slate-800">Alasan</label>
                <textarea
                    id="reason"
                    rows="4"
                    wire:model="reason"
                    autocomplete="off"
                    placeholder="Contoh: Keperluan keluarga…"
                    class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                ></textarea>
                @error('reason')
                    <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            @if ($this->selectedType !== null && $this->selectedType->attachmentRequirement !== 'none')
                <div>
                    <label for="attachment" class="block text-sm font-medium text-slate-800">
                        Lampiran
                        @if ($this->selectedType->attachmentRequirement === 'required')
                            <span class="text-red-700">(wajib)</span>
                        @else
                            <span class="font-normal text-slate-500">(opsional)</span>
                        @endif
                    </label>
                    <input
                        id="attachment"
                        type="file"
                        wire:model="attachment"
                        accept=".pdf,.jpg,.jpeg,.png"
                        class="mt-2 block w-full text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-sm file:font-medium file:text-white hover:file:bg-slate-700 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                    >
                    <p class="mt-2 text-xs text-slate-500">PDF, JPG, atau PNG, maksimal 5 MB.</p>
                    @error('attachment')
                        <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-3">
                @if ($draftId !== null)
                    <button
                        type="button"
                        wire:click="deleteDraft"
                        wire:loading.attr="disabled"
                        wire:target="deleteDraft"
                        class="rounded-lg border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 transition-colors hover:bg-red-50 focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                    >
                        <span wire:loading.remove wire:target="deleteDraft">Hapus Draf</span>
                        <span wire:loading wire:target="deleteDraft">Menghapus…</span>
                    </button>
                    <button
                        type="button"
                        wire:click="submitDraft"
                        wire:loading.attr="disabled"
                        wire:target="submitDraft"
                        class="rounded-lg bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                    >
                        <span wire:loading.remove wire:target="submitDraft">Ajukan dari Draf</span>
                        <span wire:loading wire:target="submitDraft">Mengirim…</span>
                    </button>
                @endif
                <button
                    type="button"
                    wire:click="saveDraft"
                    wire:loading.attr="disabled"
                    wire:target="saveDraft"
                    class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-800 transition-colors hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                >
                    <span wire:loading.remove wire:target="saveDraft">Simpan Draf</span>
                    <span wire:loading wire:target="saveDraft">Menyimpan…</span>
                </button>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="save"
                    class="rounded-lg bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                >
                    <span wire:loading.remove wire:target="save">Ajukan Pengajuan</span>
                    <span wire:loading wire:target="save">Mengirim…</span>
                </button>
            </div>
        </form>
    </section>

    <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-live="polite">
        <h2 class="text-sm font-semibold text-slate-900">Ringkasan</h2>

        @if (count($this->preview->errors) > 0)
            <div role="alert" class="mt-4 grid gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                @foreach ($this->preview->errors as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        @elseif ($this->preview->days > 0 && $this->startDate !== '' && $this->endDate !== '')
            <p role="status" class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                Data siap diajukan.
            </p>
        @endif

        <dl class="mt-4 grid gap-4 text-sm">
            <div>
                <dt class="text-slate-500">Jenis</dt>
                <dd class="mt-1 font-medium break-words">{{ $this->selectedType?->name ?? 'Belum dipilih' }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Jumlah</dt>
                <dd class="mt-1 font-medium tabular-nums">{{ $this->preview->days }} {{ $this->selectedUnitLabel }}</dd>
            </div>
            @if ($this->preview->balanceAfter !== null)
                <div>
                    <dt class="text-slate-500">Sisa Saldo Setelah Pengajuan</dt>
                    <dd class="mt-1 font-medium tabular-nums">{{ number_format($this->preview->balanceAfter, 2) }} hari</dd>
                </div>
            @endif
            @if ($this->preview->quotaUsed !== null)
                <div>
                    <dt class="text-slate-500">Kuota Terpakai</dt>
                    <dd class="mt-1 font-medium tabular-nums">{{ number_format($this->preview->quotaUsed, 2) }} {{ $this->selectedUnitLabel }}</dd>
                </div>
            @endif
            @if ($this->preview->quotaRemaining !== null)
                <div>
                    <dt class="text-slate-500">Sisa Kuota Setelah Pengajuan</dt>
                    <dd class="mt-1 font-medium tabular-nums">{{ number_format($this->preview->quotaRemaining, 2) }} {{ $this->selectedUnitLabel }}</dd>
                </div>
            @endif
        </dl>
    </aside>
</div>
