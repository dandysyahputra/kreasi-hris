<div class="space-y-6">
    <!-- The welcome banner carries the reference's gradient and orbit rings as the portal's single focal surface. -->
    <section class="relative isolate overflow-hidden rounded-xl border border-blue-100 bg-gradient-to-br from-white via-white to-blue-50 px-5 py-7 text-slate-900 shadow-sm sm:px-8 sm:py-9">
        <div class="pointer-events-none absolute -right-20 -top-20 h-56 w-56 rounded-full border border-blue-200/80 shadow-[0_0_0_36px_rgba(219,234,254,0.3),0_0_0_72px_rgba(219,234,254,0.22)]" aria-hidden="true"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold text-blue-800">Beranda</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-balance text-slate-900 sm:text-3xl">
                Selamat datang, {{ $this->summary->employeeName ?? Auth::user()?->name ?? 'Karyawan' }}
                </h1>
                <p class="mt-2 text-sm text-slate-600">
                    Pantau saldo cuti, kuota izin, dan pengajuan Anda dalam satu halaman.
                </p>
            </div>

            @if ($this->summary->employeeId !== null)
                <a
                    href="{{ route('leave-requests.create') }}"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-blue-800 focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 sm:w-auto"
                >
                    Ajukan pengajuan
                </a>
            @endif
        </div>
    </section>

    @if ($this->summary->employeeId !== null)
        <section class="rounded-2xl border border-indigo-200 bg-indigo-50/60 p-5 sm:p-6" aria-labelledby="ai-prefill-title">
            <h2 id="ai-prefill-title" class="text-base font-semibold text-indigo-900">Isi pengajuan dengan teks</h2>
            <p class="mt-1 text-sm text-slate-600">
                Cukup tulis jenis pengajuan dan tanggal, misalnya “besok izin datang terlambat sampai jam 10”. Jangan tulis alasan, detail kesehatan, atau data pribadi.
            </p>
            <label for="aiMessage" class="mt-4 block text-sm font-medium text-slate-800">Pesan</label>
            <textarea
                id="aiMessage"
                rows="2"
                maxlength="500"
                wire:model="aiMessage"
                class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
            ></textarea>
            <button
                type="button"
                wire:click="prefillFromAi"
                wire:loading.attr="disabled"
                wire:target="prefillFromAi"
                class="mt-3 min-h-11 rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
            >
                <span wire:loading.remove wire:target="prefillFromAi">Isi Formulir</span>
                <span wire:loading wire:target="prefillFromAi">Memproses…</span>
            </button>
            @if ($aiError !== null)
                <p role="alert" class="mt-3 text-sm text-red-700">{{ $aiError }}</p>
                <a
                    href="{{ route('leave-requests.create') }}"
                    class="mt-3 inline-flex min-h-11 items-center rounded-lg border border-indigo-300 bg-white px-4 py-2 text-sm font-semibold text-indigo-800 transition-colors hover:bg-indigo-100 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                >
                    Isi formulir manual
                </a>
            @endif
            @if ($aiSuggestionMessage !== null)
                <p role="status" class="mt-3 text-sm text-indigo-800">{{ $aiSuggestionMessage }}</p>
            @endif
        </section>
    @endif

    @if ($this->summary->employeeId === null)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:p-6">
            <h2 class="text-base font-semibold text-amber-900">Profil karyawan belum tersedia</h2>
            <p class="mt-1 max-w-2xl text-sm text-amber-800">
                Akun Anda belum terhubung ke profil karyawan aktif. Hubungi HR agar data kepegawaian dan saldo cuti dapat ditampilkan.
            </p>

            <a
                href="{{ route('account.show') }}"
                class="mt-4 inline-flex items-center rounded-lg border border-amber-300 bg-white px-3.5 py-2 text-sm font-medium text-amber-900 hover:bg-amber-100 focus-visible:ring-2 focus-visible:ring-amber-600 focus-visible:ring-offset-2"
            >
                Buka Akun
            </a>
        </section>
    @else
        <section aria-labelledby="ringkasan-beranda">
            <h2 id="ringkasan-beranda" class="sr-only">Ringkasan</h2>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-sm font-medium text-slate-600">Saldo Cuti Tahunan</p>
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700">
                            <x-portal.icon path="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </span>
                    </div>

                    <p class="mt-3 text-3xl font-semibold tabular-nums text-slate-900">
                        {{ number_format($this->summary->annualLeaveBalance ?? 0.0, 2) }}
                        <span class="text-base font-medium text-slate-500">hari</span>
                    </p>
                    <p class="mt-1 text-xs text-slate-500">Dihitung dari ledger cuti tahunan.</p>
                </div>

                @if ($this->summary->lateArrivalQuota !== null)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-sm font-medium text-slate-600">Kuota Datang Terlambat</p>
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700">
                                <x-portal.icon path="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </span>
                        </div>

                        <p class="mt-3 text-3xl font-semibold tabular-nums text-slate-900">
                            {{ number_format($this->summary->lateArrivalQuota->quotaRemaining, 0) }}
                            <span class="text-base font-medium text-slate-500">dari {{ number_format($this->summary->lateArrivalQuota->quotaLimit, 0) }} kali</span>
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Berlaku {{ $this->summary->lateArrivalQuota->periodStart->format('d M Y') }} – {{ $this->summary->lateArrivalQuota->periodEnd->format('d M Y') }}
                        </p>
                    </div>
                @endif

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-sm font-medium text-slate-600">Pengajuan Menunggu</p>
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700">
                            <x-portal.icon path="M3 12a9 9 0 1 0 2.64-6.36M3 4v5h5" />
                        </span>
                    </div>

                    <p class="mt-3 text-3xl font-semibold tabular-nums text-slate-900">
                        {{ $this->summary->counts->submitted }}
                        <span class="text-base font-medium text-slate-500">pengajuan</span>
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Disetujui {{ $this->summary->counts->approved }} · Ditolak {{ $this->summary->counts->rejected }}
                    </p>
                </div>
            </div>
        </section>

        @if ($this->canApprove)
            <a
                href="{{ route('approvals.inbox') }}"
                class="group flex flex-col gap-3 rounded-2xl border border-indigo-200 bg-indigo-50 p-5 transition-colors hover:border-indigo-300 hover:bg-indigo-100 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-indigo-700 shadow-sm">
                        <x-portal.icon path="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </span>

                    <div>
                        <h2 class="text-base font-semibold text-indigo-900">Persetujuan Tim</h2>
                        <p class="mt-0.5 text-sm text-indigo-800">Tinjau pengajuan anggota tim yang menunggu keputusan Anda.</p>
                    </div>
                </div>

                <span class="text-sm font-semibold text-indigo-700 group-hover:text-indigo-900">
                    {{ $this->summary->pendingApprovalCount }} pengajuan menunggu
                    <span aria-hidden="true">→</span>
                </span>
            </a>

            @if ($this->summary->pendingApprovals !== [])
                <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="approval-preview-title">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h2 id="approval-preview-title" class="text-base font-semibold text-slate-900">Pengajuan tertua menunggu keputusan</h2>
                            <p class="mt-1 text-sm text-slate-600">Maksimal lima pengajuan dari anggota tim Anda.</p>
                        </div>

                        <a
                            href="{{ route('approvals.inbox') }}"
                            class="rounded text-sm font-medium text-indigo-700 hover:text-indigo-900 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                        >
                            Buka antrean
                        </a>
                    </div>

                    <ul role="list" class="mt-4 divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200">
                        @foreach ($this->summary->pendingApprovals as $request)
                            <li>
                                <a
                                    href="{{ route('leave-requests.show', ['leaveRequest' => $request->id]) }}"
                                    class="flex flex-col gap-2 p-4 transition-colors hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-inset sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-900">{{ $request->leaveTypeName ?? 'Pengajuan' }}</p>
                                        <p class="mt-0.5 text-sm text-slate-600">
                                            {{ $request->startDate->format('d M Y') }} – {{ $request->endDate->format('d M Y') }}
                                            · {{ number_format((float) $request->days, 1) }} hari
                                        </p>
                                    </div>
                                    <span class="text-sm font-medium text-indigo-700">Tinjau</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="backup-requests-title">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="backup-requests-title" class="text-base font-semibold text-slate-900">Permintaan menjadi pengganti</h2>
                    <p class="mt-1 text-sm text-slate-600">Tinjau detail pekerjaan dan berikan tanggapan untuk setiap permintaan.</p>
                </div>
                <p class="text-2xl font-semibold tabular-nums text-slate-900">
                    {{ $this->pendingBackupCount }}
                    <span class="text-sm font-medium text-slate-600">menunggu</span>
                </p>
            </div>
            @if ($backupResponseStatus !== null)
                <p role="status" class="mt-3 text-sm font-medium text-emerald-700">{{ $backupResponseStatus }}</p>
            @endif
            @if ($backupResponseError !== null)
                <p role="alert" class="mt-3 text-sm font-medium text-red-700">{{ $backupResponseError }}</p>
            @endif
            @if ($this->pendingBackupCount > 0)
                <ul role="list" class="mt-4 divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200">
                    @foreach ($this->pendingBackupAssignments as $assignment)
                        <li wire:key="backup-assignment-{{ $assignment->requestId }}" class="p-4">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <p class="font-medium text-slate-900">
                                        {{ $assignment->requesterName }} · {{ $assignment->leaveTypeName }}
                                    </p>
                                    <p class="mt-1 text-sm text-slate-600">
                                        {{ $assignment->startDate->format('d M Y') }} – {{ $assignment->endDate->format('d M Y') }}
                                    </p>
                                    @if ($assignment->handoverNote !== null && trim($assignment->handoverNote) !== '')
                                        <p class="mt-2 text-sm text-slate-700">
                                            <span class="font-medium">Catatan serah terima:</span> {{ $assignment->handoverNote }}
                                        </p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 flex-wrap gap-2">
                                    <button
                                        type="button"
                                        wire:click="openBackupResponseModal({{ $assignment->requestId }}, true)"
                                        class="min-h-11 rounded-lg bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2"
                                    >
                                        Terima
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="openBackupResponseModal({{ $assignment->requestId }}, false)"
                                        class="min-h-11 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                                    >
                                        Tolak
                                    </button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-3 text-sm text-slate-600">Tidak ada permintaan pengganti yang menunggu tanggapan.</p>
            @endif
        </section>

        @if ($backupResponseModalOpen)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 p-4">
                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="backup-response-title"
                    aria-describedby="backup-response-description"
                    class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-5 shadow-xl sm:p-6"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 id="backup-response-title" class="text-lg font-semibold text-slate-900">
                                {{ $backupResponseAccept ? 'Terima permintaan pengganti?' : 'Tolak permintaan pengganti?' }}
                            </h2>
                            <p id="backup-response-description" class="mt-1 text-sm text-slate-600">
                                Respons akan dicatat pada pengajuan #{{ $backupResponseRequestId }}.
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="closeBackupResponseModal"
                            aria-label="Tutup"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus-visible:ring-2 focus-visible:ring-indigo-600"
                        >
                            <span aria-hidden="true">×</span>
                        </button>
                    </div>

                    @if ($backupResponseError !== null)
                        <p role="alert" class="mt-3 text-sm text-red-700">{{ $backupResponseError }}</p>
                    @endif

                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            wire:click="closeBackupResponseModal"
                            class="min-h-11 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            wire:click="respondToBackup"
                            wire:loading.attr="disabled"
                            wire:target="respondToBackup"
                            class="min-h-11 rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                        >
                            <span wire:loading.remove wire:target="respondToBackup">Konfirmasi tanggapan</span>
                            <span wire:loading wire:target="respondToBackup">Menyimpan…</span>
                        </button>
                    </div>
                </section>
            </div>
        @endif

        <section aria-labelledby="pintasan-beranda">
            <h2 id="pintasan-beranda" class="text-lg font-semibold tracking-tight text-slate-900">Pintasan</h2>
            <p class="mt-1 text-sm text-slate-600">Akses cepat untuk kebutuhan cuti dan izin.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                @foreach ($this->quickActions as $action)
                    <a
                        href="{{ $action['href'] }}"
                        class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-colors hover:border-indigo-300 hover:bg-indigo-50/40 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                    >
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700 transition-colors group-hover:bg-indigo-100">
                            <x-portal.icon :path="$action['icon']" />
                        </span>

                        <p class="mt-4 font-semibold text-slate-900">{{ $action['label'] }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ $action['description'] }}</p>
                        <span class="mt-3 inline-flex items-center text-sm font-medium text-indigo-700">
                            Mulai <span class="ml-1" aria-hidden="true">→</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="pengajuan-terbaru-beranda">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="pengajuan-terbaru-beranda" class="text-lg font-semibold tracking-tight text-slate-900">Pengajuan Terbaru</h2>
                    <p class="mt-1 text-sm text-slate-600">Lima pengajuan terakhir Anda.</p>
                </div>

                <a
                    href="{{ route('leave-requests.index') }}"
                    class="rounded text-sm font-medium text-indigo-700 hover:text-indigo-900 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                >
                    Lihat semua
                </a>
            </div>

            @if ($this->recentRequests === [])
                <div class="mt-4 rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center">
                    <p class="font-medium text-slate-900">Belum ada pengajuan</p>
                    <p class="mt-1 text-sm text-slate-600">Mulai pengajuan cuti atau izin pertama Anda.</p>

                    <a
                        href="{{ route('leave-requests.create') }}"
                        class="mt-4 inline-flex items-center rounded-lg bg-indigo-700 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-800 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2"
                    >
                        Ajukan sekarang
                    </a>
                </div>
            @else
                <ul role="list" class="mt-4 divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    @foreach ($this->recentRequests as $request)
                        <li wire:key="recent-request-{{ $request['id'] }}">
                            <a
                                href="{{ route('leave-requests.show', ['leaveRequest' => $request['id']]) }}"
                                class="flex flex-col gap-3 p-4 transition-colors hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-inset sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="min-w-0">
                                    <p class="font-medium text-slate-900">{{ $request['leaveTypeName'] }}</p>
                                    <p class="mt-0.5 text-sm text-slate-600">
                                        {{ $request['period'] }} · <span class="tabular-nums">{{ $request['daysLabel'] }}</span>
                                    </p>
                                </div>

                                <div class="flex items-center justify-between gap-3 sm:justify-end">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $request['statusClasses'] }}">
                                        {{ $request['statusLabel'] }}
                                    </span>
                                    <span class="text-sm font-medium text-indigo-700">Detail</span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
</div>
