<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <h1 class="text-2xl font-semibold tracking-tight text-balance">Detail Pengajuan</h1>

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

    <dl class="mt-4 grid gap-4 text-sm">
        <div>
            <dt class="text-slate-500">Karyawan</dt>
            <dd class="mt-1 font-medium break-words">{{ $request->employeeName }}</dd>
        </div>
        <div>
            <dt class="text-slate-500">Jenis Pengajuan</dt>
            <dd class="mt-1 font-medium break-words">{{ $request->leaveTypeName }}</dd>
        </div>
        <div>
            <dt class="text-slate-500">Tanggal Mulai</dt>
            <dd class="mt-1 font-medium tabular-nums">{{ $request->startDate->format('d F Y') }}</dd>
        </div>
        <div>
            <dt class="text-slate-500">Tanggal Selesai</dt>
            <dd class="mt-1 font-medium tabular-nums">{{ $request->endDate->format('d F Y') }}</dd>
        </div>
        <div>
            <dt class="text-slate-500">Jumlah Hari</dt>
            <dd class="mt-1 font-medium tabular-nums">{{ number_format($request->days, 2) }} hari</dd>
        </div>
        <div>
            <dt class="text-slate-500">Alasan</dt>
            <dd class="mt-1 whitespace-pre-wrap break-words">{{ $request->reason }}</dd>
        </div>
        <div>
            <dt class="text-slate-500">Status</dt>
            <dd class="mt-1 font-medium {{ $request->status->value === 'approved' ? 'text-emerald-700' : ($request->status->value === 'rejected' ? 'text-red-700' : ($request->status->value === 'cancelled' ? 'text-indigo-700' : 'text-slate-600')) }}">
                {{ $request->status->getLabel() }}
            </dd>
        </div>
        <div>
            <dt class="text-slate-500">Diajukan Pada</dt>
            <dd class="mt-1 font-medium">{{ $request->submittedAt?->format('d F Y H:i') ?? '-' }}</dd>
        </div>
    </dl>

    @if ($request->attachmentDocumentId !== null)
        <div class="mt-6 rounded-lg border border-slate-200 bg-slate-50 p-4">
            <dt class="text-slate-500 text-xs uppercase tracking-wider">Lampiran</dt>
            <dd class="mt-1">
                @if (Route::has('leave-attachments.show'))
                    <a href="{{ route('leave-attachments.show', $request->attachmentDocumentId) }}" class="text-indigo-600 hover:text-indigo-800 font-medium text-sm focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">
                        Unduh Lampiran
                    </a>
                @else
                    <span class="text-sm text-slate-500">Lampiran tersedia (unduhan akan tersedia di fase berikutnya)</span>
                @endif
            </dd>
        </div>
    @endif

    <h2 class="mt-8 text-sm font-semibold text-slate-900 uppercase tracking-wider">Riwayat Keputusan</h2>

    @if (empty($decisions))
        <p class="mt-2 text-sm text-slate-500">Belum ada keputusan pengajuan ini.</p>
    @else
        <table class="mt-2 w-full text-sm divide-y divide-slate-200 rounded-lg border border-slate-200">
            <thead>
                <tr>
                    <th class="px-4 py-3 text-xs font-medium text-slate-500 uppercase tracking-wider">Tanggal</th>
                    <th class="px-4 py-3 text-xs font-medium text-slate-500 uppercase tracking-wider">Tindakan</th>
                    <th class="px-4 py-3 text-xs font-medium text-slate-500 uppercase tracking-wider">Oleh</th>
                    <th class="px-4 py-3 text-xs font-medium text-slate-500 uppercase tracking-wider">Alasan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($decisions as $decision)
                    <tr>
                        <td class="px-4 py-3 tabular-nums text-sm">{{ $decision->decidedAt->format('d M Y H:i') }}</td>
                        <td class="px-4 py-3 text-sm font-medium {{ $decision->decision->value === 'approved' ? 'text-emerald-700' : ($decision->decision->value === 'rejected' ? 'text-red-700' : 'text-indigo-700') }}">
                            {{ $decision->historyLabel() }}
                        </td>
                        <td class="px-4 py-3 text-sm">{{ $decision->actorName }}</td>
                        <td class="px-4 py-3 text-sm">{{ $decision->reason ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>