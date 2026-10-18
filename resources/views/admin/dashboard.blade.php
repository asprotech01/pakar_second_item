@extends('layouts.app')

@section('title', 'Dashboard Admin | Tilik')

@section('content')
<div class="page-wrap admin-page">
    <div class="admin-shell">
        @include('admin.partials.sidebar')

        <main class="admin-content">
            <header class="admin-topbar">
                <div>
                    <div class="admin-breadcrumb-pill">
                        <span class="status-dot"></span> SISTEM PAKAR ONLINE
                    </div>
                    <h1>Dashboard Operasional</h1>
                    <p class="intro-copy">Monitoring aktivitas asesmen perangkat bekas, metrik inferensi, dan status basis pengetahuan.</p>
                </div>
                <div class="admin-topbar-actions">
                    <a class="button button-dark" href="{{ route('admin.knowledge-base.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 15px; height: 15px;" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <span>Kelola Basis Data</span>
                    </a>
                </div>
            </header>

            <!-- Metric Stat Cards -->
            <section class="admin-metrics-grid">
                <article class="admin-stat-card">
                    <div class="stat-card-header">
                        <span class="eyebrow">TOTAL ASESMEN</span>
                        <span class="stat-card-icon icon-cyan">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 16px; height: 16px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                        </span>
                    </div>
                    <h2>{{ number_format($stats['assessments_total']) }}</h2>
                    <span class="stat-card-footer">Semua sesi pemeriksaan tercatat</span>
                </article>

                <article class="admin-stat-card">
                    <div class="stat-card-header">
                        <span class="eyebrow">SELESAI DIEVALUASI</span>
                        <span class="stat-card-icon icon-emerald">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 16px; height: 16px;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        </span>
                    </div>
                    <h2>{{ number_format($stats['assessments_completed']) }}</h2>
                    <span class="stat-card-footer">
                        @php
                            $rate = $stats['assessments_total'] > 0 ? ($stats['assessments_completed'] / $stats['assessments_total']) * 100 : 0;
                        @endphp
                        {{ number_format($rate, 0) }}% tingkat penyelesaian
                    </span>
                </article>

                <article class="admin-stat-card">
                    <div class="stat-card-header">
                        <span class="eyebrow">BASIS ATURAN (RULES)</span>
                        <span class="stat-card-icon icon-amber">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 16px; height: 16px;"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                        </span>
                    </div>
                    <h2>{{ $stats['rules_total'] }}</h2>
                    <span class="stat-card-footer">{{ $stats['rules_active'] }} aktif · {{ $stats['facts_total'] }} fakta teknis</span>
                </article>

                <article class="admin-stat-card">
                    <div class="stat-card-header">
                        <span class="eyebrow">VALIDASI PAKAR</span>
                        <span class="stat-card-icon icon-purple">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 16px; height: 16px;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        </span>
                    </div>
                    <h2>{{ $stats['rules_validated'] }} <span style="font-size: 1.2rem; color: var(--muted); font-weight: 500;">/ {{ $stats['rules_total'] }}</span></h2>
                    <span class="stat-card-footer">{{ $stats['experts_total'] }} pakar terdaftar</span>
                </article>
            </section>

            <!-- Quick Action Shortcut Pills -->
            <section class="admin-shortcuts-row">
                <span class="shortcuts-label">Aksi Cepat:</span>
                <a class="shortcut-pill" href="{{ route('admin.knowledge-base.index', ['tab' => 'rules']) }}">
                    <svg class="shortcut-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                    <span>Aturan &amp; Fakta</span>
                </a>
                <a class="shortcut-pill" href="{{ route('admin.knowledge-base.index', ['tab' => 'experts']) }}">
                    <svg class="shortcut-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>
                    <span>Validasi Pakar</span>
                </a>
                <a class="shortcut-pill" href="{{ route('admin.knowledge-base.index', ['tab' => 'devices']) }}">
                    <svg class="shortcut-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>
                    <span>Tipe Perangkat ({{ $stats['device_types_total'] }})</span>
                </a>
                <a class="shortcut-pill" href="{{ route('admin.knowledge-base.index', ['tab' => 'questions']) }}">
                    <svg class="shortcut-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect></svg>
                    <span>Pertanyaan Inspeksi</span>
                </a>
            </section>

            <!-- Main Content Grid -->
            <section class="admin-panels-grid">
                <!-- Left: Recent Assessments -->
                <article class="admin-panel">
                    <div class="panel-header">
                        <div>
                            <p class="eyebrow">AKTIVITAS SISTEM</p>
                            <h3>Asesmen Terbaru</h3>
                        </div>
                        <a class="button button-quiet" style="font-size: 11px; padding: 4px 10px; min-height: 28px;" href="{{ route('assessments.history') }}">
                            Semua Riwayat →
                        </a>
                    </div>

                    @if ($recentAssessments->isEmpty())
                        <div class="empty-history compact"><span class="empty-history-mark">—</span><span>Belum ada sesi asesmen yang tercatat.</span></div>
                    @else
                        <div class="table-wrap">
                            <table class="admin-compact-table">
                                <thead>
                                    <tr>
                                        <th>Perangkat</th>
                                        <th>Pengguna</th>
                                        <th>Waktu</th>
                                        <th>Hasil Putusan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentAssessments as $assessment)
                                        <tr>
                                            <td>
                                                <div class="device-cell">
                                                    <strong>{{ $assessment->device?->name ?: (data_get($assessment->device_details, 'label') ?: $assessment->deviceType?->name ?: 'Perangkat') }}</strong>
                                                    <small>{{ $assessment->deviceType?->platform ? strtoupper($assessment->deviceType->platform) : 'UMUM' }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="user-cell">{{ $assessment->user?->name ?: 'Tamu' }}</span>
                                            </td>
                                            <td>
                                                <small class="time-cell">{{ $assessment->created_at->format('d/m/Y H:i') }}</small>
                                            </td>
                                            <td>
                                                @php
                                                    $classification = optional($assessment->result)->classification;
                                                @endphp
                                                @if ($classification)
                                                    <span class="result-pill result-{{ $classification }}">
                                                        {{ str_replace('_', ' ', $classification) }}
                                                    </span>
                                                @else
                                                    <span class="result-pill result-pending">
                                                        Dalam Proses
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($assessment->status === 'evaluated')
                                                    <a class="btn-action-view" href="{{ route('assessments.result', $assessment) }}" title="Lihat Laporan Evaluasi">
                                                        Laporan
                                                    </a>
                                                @else
                                                    <a class="btn-action-continue" href="{{ route('assessments.show', $assessment) }}" title="Lanjutkan Sesi">
                                                        Lanjutkan
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </article>

                <!-- Right: Engine Diagnostics & Health -->
                <article class="admin-panel">
                    <div class="panel-header">
                        <div>
                            <p class="eyebrow">DIAGNOSTIK</p>
                            <h3>Status Mesin Inferensi</h3>
                        </div>
                    </div>

                    <div class="engine-status-list">
                        <div class="engine-status-item">
                            <div class="engine-status-info">
                                <strong>Forward Chaining</strong>
                                <small>Penelusuran fakta dari bukti awal ke kesimpulan</small>
                            </div>
                            <span class="badge badge-success">AKTIF</span>
                        </div>

                        <div class="engine-status-item">
                            <div class="engine-status-info">
                                <strong>Certainty Factor (CF)</strong>
                                <small>Kombinasi bobot pakar dan keyakinan user</small>
                            </div>
                            <span class="badge badge-success">NORMAL</span>
                        </div>

                        <div class="engine-status-item">
                            <div class="engine-status-info">
                                <strong>Aturan Tervalidasi</strong>
                                <small>{{ $stats['rules_validated'] }} dari {{ $stats['rules_total'] }} aturan memiliki validasi pakar</small>
                            </div>
                            <span class="badge {{ $stats['rules_validated'] === $stats['rules_total'] ? 'badge-success' : 'badge-warning' }}">
                                {{ $stats['rules_total'] > 0 ? round(($stats['rules_validated'] / $stats['rules_total']) * 100) : 0 }}%
                            </span>
                        </div>

                        <div class="engine-status-item">
                            <div class="engine-status-info">
                                <strong>Tipe Perangkat Terdaftar</strong>
                                <small>Android & iOS dengan profil pertanyaan siap pakai</small>
                            </div>
                            <span class="badge badge-info">{{ $stats['device_types_total'] }} Tipe</span>
                        </div>
                    </div>

                    <div class="panel-divider"></div>

                    <div class="panel-header" style="margin-top: 14px;">
                        <div>
                            <p class="eyebrow">CHECKLIST</p>
                            <h3>Prioritas Admin</h3>
                        </div>
                    </div>
                    <ul class="admin-checklist">
                        <li>Validasi rule baru dengan bobot pakar terverifikasi.</li>
                        <li>Pastikan ambang batas (confidence & completeness threshold) sesuai standar.</li>
                        <li>Audit kesesuaian harga estimasi pasar dengan kondisi perangkat.</li>
                    </ul>
                </article>
            </section>
        </main>
    </div>
</div>
@endsection
