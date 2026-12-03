<x-filament-panels::page>
    <section class="admin-dashboard" aria-labelledby="admin-dashboard-title">
        <header class="admin-dashboard-head">
            <div>
                <p class="admin-dashboard-eyebrow">HRIS / DASHBOARD</p>
                <h1 id="admin-dashboard-title">Dashboard</h1>
            </div>
            <span class="admin-dashboard-year">Tahun {{ now(config('app.display_timezone'))->year }}</span>
        </header>

        <section class="admin-dashboard-welcome" aria-label="Selamat datang">
            <div class="admin-dashboard-welcome-copy">
                <p class="admin-dashboard-eyebrow">Selamat datang kembali</p>
                <h2>Halo, {{ auth()->user()->name }}</h2>
                <p>{{ auth()->user()->role->label() }}</p>
            </div>
            <a href="/admin/leave-requests" class="admin-dashboard-primary-action">
                Lihat pengajuan
                <span aria-hidden="true">›</span>
            </a>
        </section>

        <section class="admin-dashboard-metrics" aria-label="Ringkasan perusahaan">
            <article class="admin-dashboard-metric">
                <span class="admin-dashboard-metric-icon admin-dashboard-metric-icon--blue">
                    <x-filament::icon icon="heroicon-o-user-group" class="size-5" aria-hidden="true" />
                </span>
                <span class="admin-dashboard-metric-label">Karyawan aktif</span>
                <strong>{{ number_format($summary->activeEmployeeCount, 0, ',', '.') }}</strong>
                <span class="admin-dashboard-metric-detail">Status kepegawaian aktif</span>
            </article>

            <article class="admin-dashboard-metric">
                <span class="admin-dashboard-metric-icon admin-dashboard-metric-icon--amber">
                    <x-filament::icon icon="heroicon-o-clock" class="size-5" aria-hidden="true" />
                </span>
                <span class="admin-dashboard-metric-label">Menunggu keputusan</span>
                <strong>{{ number_format($summary->waitingApproval, 0, ',', '.') }}</strong>
                <span class="admin-dashboard-metric-detail">Pengajuan belum diputuskan</span>
            </article>

            <article class="admin-dashboard-metric">
                <span class="admin-dashboard-metric-icon admin-dashboard-metric-icon--green">
                    <x-filament::icon icon="heroicon-o-check-circle" class="size-5" aria-hidden="true" />
                </span>
                <span class="admin-dashboard-metric-label">Disetujui</span>
                <strong>{{ number_format($summary->approved, 0, ',', '.') }}</strong>
                <span class="admin-dashboard-metric-detail">Pengajuan berstatus disetujui</span>
            </article>

            <article class="admin-dashboard-metric">
                <span class="admin-dashboard-metric-icon admin-dashboard-metric-icon--slate">
                    <x-filament::icon icon="heroicon-o-clipboard-document-list" class="size-5" aria-hidden="true" />
                </span>
                <span class="admin-dashboard-metric-label">Total pengajuan</span>
                <strong>{{ number_format($summary->submittedTotal, 0, ',', '.') }}</strong>
                <span class="admin-dashboard-metric-detail">Seluruh status pengajuan</span>
            </article>
        </section>

        <section class="admin-dashboard-quick-actions" aria-labelledby="admin-dashboard-actions-title">
            <header class="admin-dashboard-section-header">
                <div>
                    <p class="admin-dashboard-eyebrow">Aksi cepat</p>
                    <h2 id="admin-dashboard-actions-title">Buka modul</h2>
                </div>
                <a href="/admin/leave-requests">Lihat semua pengajuan</a>
            </header>

            <div class="admin-dashboard-links">
                <a href="/admin/leave-requests" class="admin-dashboard-link-card">
                    <span class="admin-dashboard-link-icon admin-dashboard-link-icon--blue">
                        <x-filament::icon icon="heroicon-o-clipboard-document-list" class="size-5" aria-hidden="true" />
                    </span>
                    <span class="admin-dashboard-link-card-copy">
                        <strong>Tinjau pengajuan</strong>
                        <span>Periksa status dan keputusan pengajuan.</span>
                    </span>
                    <span class="admin-dashboard-link-arrow" aria-hidden="true">›</span>
                </a>

                <a href="/admin/employees" class="admin-dashboard-link-card">
                    <span class="admin-dashboard-link-icon admin-dashboard-link-icon--cyan">
                        <x-filament::icon icon="heroicon-o-users" class="size-5" aria-hidden="true" />
                    </span>
                    <span class="admin-dashboard-link-card-copy">
                        <strong>Kelola karyawan</strong>
                        <span>Perbarui profil dan hubungan atasan.</span>
                    </span>
                    <span class="admin-dashboard-link-arrow" aria-hidden="true">›</span>
                </a>

                <a href="/admin/holidays" class="admin-dashboard-link-card">
                    <span class="admin-dashboard-link-icon admin-dashboard-link-icon--amber">
                        <x-filament::icon icon="heroicon-o-calendar-days" class="size-5" aria-hidden="true" />
                    </span>
                    <span class="admin-dashboard-link-card-copy">
                        <strong>Kelola hari libur</strong>
                        <span>Atur kalender libur perusahaan.</span>
                    </span>
                    <span class="admin-dashboard-link-arrow" aria-hidden="true">›</span>
                </a>
            </div>
        </section>

        <div class="admin-dashboard-lower">
            <section class="admin-dashboard-panel admin-dashboard-recent" aria-labelledby="admin-dashboard-recent-title">
                <header class="admin-dashboard-section-header">
                    <div>
                        <p class="admin-dashboard-eyebrow">Aktivitas terbaru</p>
                        <h2 id="admin-dashboard-recent-title">Pengajuan terbaru</h2>
                    </div>
                    <a href="/admin/leave-requests">Lihat riwayat</a>
                </header>

                @if ($summary->recentRequests === [])
                    <div class="admin-dashboard-empty">
                        <p>Belum ada pengajuan.</p>
                        <span>Pengajuan karyawan akan tampil di sini.</span>
                    </div>
                @else
                    <ul class="admin-dashboard-request-list">
                        @foreach ($summary->recentRequests as $request)
                            <li>
                                <a href="{{ \App\Filament\Resources\LeaveRequests\LeaveRequestResource::getUrl('view', ['record' => $request->id]) }}">
                                    <span class="admin-dashboard-request-copy">
                                        <strong>{{ $request->employeeName ?? 'Karyawan #'.$request->employeeId }}</strong>
                                        <span>
                                            {{ $request->leaveTypeName ?? 'Jenis pengajuan' }}
                                            · {{ $request->startDate->format('d M Y') }}–{{ $request->endDate->format('d M Y') }}
                                            · {{ number_format($request->days, 1, ',', '.') }} hari
                                        </span>
                                    </span>
                                    <span class="admin-dashboard-request-meta">
                                        <span class="admin-dashboard-status admin-dashboard-status--{{ $request->status->value }}">
                                            {{ $request->status->getLabel() }}
                                        </span>
                                        <span class="admin-dashboard-request-date">
                                            {{ $request->submittedAt?->format('d M Y') ?? 'Tanggal tidak tersedia' }}
                                        </span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <aside class="admin-dashboard-aside">
                <section class="admin-dashboard-panel admin-dashboard-balance" aria-labelledby="admin-dashboard-balance-title">
                    <p class="admin-dashboard-eyebrow">Hak cuti</p>
                    <h2 id="admin-dashboard-balance-title">Saldo cuti tahunan</h2>
                    <strong>{{ number_format($summary->annualLeaveBalance, 2, ',', '.') }} <span>hari</span></strong>
                    <p>Akumulasi saldo karyawan aktif dari ledger.</p>
                </section>

                <section class="admin-dashboard-panel admin-dashboard-queue" aria-labelledby="admin-dashboard-queue-title">
                    <div class="admin-dashboard-queue-heading">
                        <div>
                            <p class="admin-dashboard-eyebrow">Persetujuan</p>
                            <h2 id="admin-dashboard-queue-title">Antrean menunggu</h2>
                        </div>
                        <span>{{ number_format($summary->waitingApproval, 0, ',', '.') }}</span>
                    </div>
                    <p>
                        @if ($summary->waitingApproval === 0)
                            Tidak ada pengajuan yang menunggu keputusan.
                        @else
                            Pengajuan menunggu keputusan atasan.
                        @endif
                    </p>
                    <a href="/admin/leave-requests">Buka pengajuan <span aria-hidden="true">›</span></a>
                </section>
            </aside>
        </div>
    </section>
</x-filament-panels::page>
