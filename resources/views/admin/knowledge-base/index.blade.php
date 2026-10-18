@extends('layouts.app')

@section('title', 'Basis Pengetahuan | Admin Tilik')

@section('content')
<div class="page-wrap admin-page">
    <div class="admin-shell">
        @include('admin.partials.sidebar')

        <main class="admin-content">
            <header class="admin-topbar">
                <div>
                    <div class="admin-breadcrumb-pill">
                        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                        <span>/</span>
                        <span>Basis Pengetahuan</span>
                    </div>
                    <h1>Basis Pengetahuan</h1>
                    <p class="intro-copy">Kelola fakta teknis, aturan Forward Chaining, validasi pakar, katalog tipe perangkat, dan kuesioner inspeksi.</p>
                </div>
                <div class="admin-topbar-actions">
                    <a class="button button-quiet" href="{{ route('admin.dashboard') }}">
                        ← Kembali ke Dashboard
                    </a>
                </div>
            </header>

            @if (session('status'))
                <div class="admin-alert-banner alert-success" role="status">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 18px; height: 18px;"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="admin-alert-banner alert-danger" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 18px; height: 18px;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <!-- Knowledge Base Summary Metric Cards -->
            <section class="admin-metrics-grid">
                <article class="admin-stat-card">
                    <div class="stat-card-header">
                        <span class="eyebrow">FAKTA TERCATAT</span>
                        <span class="stat-card-icon icon-cyan">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 16px; height: 16px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                        </span>
                    </div>
                    <h2>{{ $stats['facts_total'] }}</h2>
                    <span class="stat-card-footer">Fakta awal &amp; kesimpulan</span>
                </article>

                <article class="admin-stat-card">
                    <div class="stat-card-header">
                        <span class="eyebrow">ATURAN FORWARD CHAINING</span>
                        <span class="stat-card-icon icon-amber">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 16px; height: 16px;"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                        </span>
                    </div>
                    <h2>{{ $stats['rules_total'] }}</h2>
                    <span class="stat-card-footer">{{ $stats['rules_validated'] }} tervalidasi pakar</span>
                </article>

                <article class="admin-stat-card">
                    <div class="stat-card-header">
                        <span class="eyebrow">VALIDASI PAKAR</span>
                        <span class="stat-card-icon icon-purple">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 16px; height: 16px;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                        </span>
                    </div>
                    <h2>{{ $stats['rules_validated'] }}</h2>
                    <span class="stat-card-footer">{{ $stats['rules_pending_validation'] }} menunggu validasi</span>
                </article>

                <article class="admin-stat-card">
                    <div class="stat-card-header">
                        <span class="eyebrow">PERTANYAAN INSPEKSI</span>
                        <span class="stat-card-icon icon-emerald">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 16px; height: 16px;"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                        </span>
                    </div>
                    <h2>{{ $stats['questions_total'] }}</h2>
                    <span class="stat-card-footer">{{ $stats['question_options_total'] }} opsi jawaban</span>
                </article>
            </section>

            <!-- Main Tab Navigation -->
            <div class="admin-tabs-nav" role="tablist">
                @php
                    $activeTab = request('tab', 'rules');
                @endphp
                <button type="button" class="admin-tab-btn {{ $activeTab === 'rules' ? 'is-active' : '' }}" data-tab-target="tab-rules">
                    <svg class="tab-btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                    <span class="tab-btn-text">Aturan &amp; Fakta</span>
                    <span class="admin-tab-badge">{{ $facts->count() + $rules->count() }}</span>
                </button>
                <button type="button" class="admin-tab-btn {{ $activeTab === 'experts' ? 'is-active' : '' }}" data-tab-target="tab-experts">
                    <svg class="tab-btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>
                    <span class="tab-btn-text">Pakar &amp; Validasi</span>
                    <span class="admin-tab-badge">{{ $experts->count() }}</span>
                </button>
                <button type="button" class="admin-tab-btn {{ $activeTab === 'devices' ? 'is-active' : '' }}" data-tab-target="tab-devices">
                    <svg class="tab-btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>
                    <span class="tab-btn-text">Katalog Perangkat</span>
                    <span class="admin-tab-badge">{{ $deviceTypes->count() }}</span>
                </button>
                <button type="button" class="admin-tab-btn {{ $activeTab === 'questions' ? 'is-active' : '' }}" data-tab-target="tab-questions">
                    <svg class="tab-btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect></svg>
                    <span class="tab-btn-text">Instrumen Inspeksi</span>
                    <span class="admin-tab-badge">{{ $questions->count() }}</span>
                </button>
            </div>

            <!-- Tab Panels Inclusion -->
            <div class="admin-tab-panels">
                @include('admin.knowledge-base.tabs.rules')
                @include('admin.knowledge-base.tabs.experts')
                @include('admin.knowledge-base.tabs.devices')
                @include('admin.knowledge-base.tabs.questions')
            </div>
        </main>
    </div>
</div>
@endsection
