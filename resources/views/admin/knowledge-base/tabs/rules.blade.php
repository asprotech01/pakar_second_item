<div class="admin-tab-content {{ request('tab', 'rules') === 'rules' ? 'is-active' : '' }}" id="tab-rules">
    <!-- Header with Action Buttons -->
    <div class="tab-toolbar">
        <div>
            <h3>Aturan Inferensi & Fakta Teknis</h3>
            <p class="tab-toolbar-desc">Kelola fakta teknis kondisi perangkat dan aturan implikasi Forward Chaining dengan Certainty Factor.</p>
        </div>
        <div class="tab-toolbar-actions">
            <button type="button" class="button button-dark" data-open-modal="modal-add-fact">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 14px; height: 14px;" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Tambah Fakta</span>
            </button>
            <button type="button" class="button button-accent" data-open-modal="modal-add-rule">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 14px; height: 14px;" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Tambah Rule</span>
            </button>
        </div>
    </div>

    <!-- Section 1: Facts Table -->
    <section class="admin-section-card">
        <div class="section-card-header">
            <div>
                <span class="eyebrow">INVENTARIS FAKTA</span>
                <h4>Daftar Fakta Teknis ({{ $facts->count() }})</h4>
            </div>
            <div class="table-search-wrap">
                <input type="text" class="table-search-input" placeholder="Cari kode atau nama fakta..." data-table-search="table-facts">
            </div>
        </div>

        <div class="table-wrap">
            <table class="admin-table" id="table-facts">
                <thead>
                    <tr>
                        <th style="width: 140px;">Kode</th>
                        <th>Nama Fakta</th>
                        <th style="width: 120px;">Tipe</th>
                        <th style="width: 150px;">Klasifikasi</th>
                        <th style="width: 110px;">Risiko</th>
                        <th style="width: 90px;">Status</th>
                        <th style="width: 130px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($facts as $fact)
                        <tr>
                            <td>
                                <code class="code-badge">{{ $fact->code }}</code>
                            </td>
                            <td>
                                <strong>{{ $fact->name }}</strong>
                                @if ($fact->description)
                                    <small class="text-muted d-block">{{ $fact->description }}</small>
                                @endif
                            </td>
                            <td>
                                @if ($fact->is_conclusion)
                                    <span class="badge badge-purple">Kesimpulan</span>
                                @else
                                    <span class="badge badge-neutral">Kondisi Awal</span>
                                @endif
                            </td>
                            <td>
                                @if ($fact->classification)
                                    <span class="result-pill result-{{ $fact->classification }}">
                                        {{ str_replace('_', ' ', $fact->classification) }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $riskBadges = [
                                        'low' => 'badge-success',
                                        'medium' => 'badge-warning',
                                        'high' => 'badge-danger',
                                        'critical' => 'badge-danger',
                                        'unknown' => 'badge-neutral',
                                    ];
                                @endphp
                                @if ($fact->risk_level)
                                    <span class="badge {{ $riskBadges[$fact->risk_level] ?? 'badge-neutral' }}">
                                        {{ strtoupper($fact->risk_level) }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $fact->is_active ? 'badge-success' : 'badge-neutral' }}">
                                    {{ $fact->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div class="admin-actions-cell">
                                    <button type="button" class="btn-action-edit" data-open-modal="modal-edit-fact-{{ $fact->id }}" title="Edit Fakta">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.knowledge-base.facts.destroy', $fact) }}" class="inline" onsubmit="return confirm('Yakin ingin menghapus fakta ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action-delete" title="Hapus Fakta">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-table-cell">Belum ada fakta yang tercatat dalam sistem.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Section 2: Rules Table -->
    <section class="admin-section-card" style="margin-top: 24px;">
        <div class="section-card-header">
            <div>
                <span class="eyebrow">INVENTARIS ATURAN</span>
                <h4>Daftar Aturan Inferensi ({{ $rules->count() }})</h4>
            </div>
            <div class="table-search-wrap">
                <input type="text" class="table-search-input" placeholder="Cari kode atau aturan..." data-table-search="table-rules">
            </div>
        </div>

        <div class="table-wrap">
            <table class="admin-table" id="table-rules">
                <thead>
                    <tr>
                        <th style="width: 140px;">Kode</th>
                        <th>Aturan Implikasi (IF ➔ THEN)</th>
                        <th style="width: 110px;">CF Pakar</th>
                        <th style="width: 130px;">Klasifikasi</th>
                        <th style="width: 150px;">Validasi Pakar</th>
                        <th style="width: 80px;">Status</th>
                        <th style="width: 130px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rules as $rule)
                        @php
                            $condition = $rule->conditions->first();
                        @endphp
                        <tr>
                            <td>
                                <code class="code-badge">{{ $rule->code }}</code>
                                <small class="text-muted d-block">Prio: {{ $rule->priority }}</small>
                            </td>
                            <td>
                                <div class="rule-flow">
                                    <div class="rule-premise">
                                        <span class="rule-kw">JIKA:</span>
                                        <strong>{{ $condition?->fact?->name ?: 'Kondisi belum diset' }}</strong>
                                        <code class="code-sm">({{ $condition?->fact?->code ?: '—' }})</code>
                                    </div>
                                    <div class="rule-consequence">
                                        <span class="rule-kw">MAKA:</span>
                                        <strong>{{ $rule->conclusion?->name ?: 'Kesimpulan belum diset' }}</strong>
                                        <code class="code-sm">({{ $rule->conclusion?->code ?: '—' }})</code>
                                    </div>
                                </div>
                                @if ($rule->description)
                                    <small class="text-muted d-block mt-1">{{ $rule->description }}</small>
                                @endif
                            </td>
                            <td>
                                <div class="cf-meter-cell">
                                    <span class="cf-value">{{ number_format($rule->certainty_factor, 2) }}</span>
                                    <div class="cf-mini-bar">
                                        <span style="width: {{ $rule->certainty_factor * 100 }}%;"></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($rule->classification)
                                    <span class="result-pill result-{{ $rule->classification }}">
                                        {{ str_replace('_', ' ', $rule->classification) }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($rule->experts->isNotEmpty())
                                    <span class="badge badge-success" title="Divalidasi oleh {{ $rule->experts->pluck('name')->implode(', ') }}">
                                        ✓ {{ $rule->experts->count() }} Pakar
                                    </span>
                                @else
                                    <span class="badge badge-warning">Menunggu</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $rule->is_active ? 'badge-success' : 'badge-neutral' }}">
                                    {{ $rule->is_active ? 'Aktif' : 'Off' }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div class="admin-actions-cell">
                                    <button type="button" class="btn-action-edit" data-open-modal="modal-edit-rule-{{ $rule->id }}" title="Edit Rule">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.knowledge-base.rules.destroy', $rule) }}" class="inline" onsubmit="return confirm('Yakin ingin menghapus rule ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action-delete" title="Hapus Rule">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-table-cell">Belum ada aturan (rule) yang tercatat dalam sistem.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- ================= MODALS FOR FACTS & RULES ================= -->

<!-- Modal: Tambah Fakta Baru -->
<dialog class="admin-modal" id="modal-add-fact">
    <div class="modal-container">
        <header class="modal-header">
            <div>
                <span class="eyebrow">FORM FAKTA</span>
                <h3>Tambah Fakta Teknis Baru</h3>
            </div>
            <button type="button" class="modal-close-btn" data-close-modal="modal-add-fact" aria-label="Tutup">&times;</button>
        </header>
        <form method="POST" action="{{ route('admin.knowledge-base.facts.store') }}">
            @csrf
            <div class="modal-body">
                <div class="form-grid">
                    <label>
                        Kode Fakta <span class="required-mark">*</span>
                        <input type="text" name="code" value="{{ old('code') }}" placeholder="cth: battery_degraded" required>
                    </label>
                    <label>
                        Nama Fakta <span class="required-mark">*</span>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="cth: Kesehatan Baterai Menurun" required>
                    </label>
                    <label>
                        Klasifikasi Putusan
                        <select name="classification">
                            <option value="">-- Tidak Ada Klasifikasi --</option>
                            <option value="layak">layak</option>
                            <option value="bersyarat">bersyarat</option>
                            <option value="tidak_direkomendasikan">tidak_direkomendasikan</option>
                            <option value="unverified">unverified</option>
                        </select>
                    </label>
                    <label>
                        Tingkat Risiko
                        <select name="risk_level">
                            <option value="">-- Tidak Ada --</option>
                            <option value="low">low (Rendah)</option>
                            <option value="medium">medium (Sedang)</option>
                            <option value="high">high (Tinggi)</option>
                            <option value="critical">critical (Kritis)</option>
                            <option value="unknown">unknown (Tidak Diketahui)</option>
                        </select>
                    </label>
                    <label class="checkbox-field">
                        <input type="checkbox" name="is_conclusion" value="1" {{ old('is_conclusion') ? 'checked' : '' }}>
                        <span>Fakta ini merupakan Kesimpulan Akhir</span>
                    </label>
                    <label class="checkbox-field">
                        <input type="checkbox" name="is_active" value="1" checked>
                        <span>Fakta Aktif</span>
                    </label>
                </div>
                <label style="margin-top: 12px; display: block;">
                    Deskripsi Detail
                    <textarea name="description" rows="2" placeholder="Penjelasan teknis terkait fakta kondisi ini...">{{ old('description') }}</textarea>
                </label>
            </div>
            <footer class="modal-footer">
                <button type="button" class="button button-quiet" data-close-modal="modal-add-fact">Batal</button>
                <button type="submit" class="button button-dark">Simpan Fakta</button>
            </footer>
        </form>
    </div>
</dialog>

<!-- Modal: Tambah Rule Baru -->
<dialog class="admin-modal" id="modal-add-rule">
    <div class="modal-container">
        <header class="modal-header">
            <div>
                <span class="eyebrow">FORM ATURAN</span>
                <h3>Tambah Aturan Inferensi Baru</h3>
            </div>
            <button type="button" class="modal-close-btn" data-close-modal="modal-add-rule" aria-label="Tutup">&times;</button>
        </header>
        <form method="POST" action="{{ route('admin.knowledge-base.rules.store') }}">
            @csrf
            <div class="modal-body">
                <div class="form-grid">
                    <label>
                        Kode Rule <span class="required-mark">*</span>
                        <input type="text" name="code" value="{{ old('code') }}" placeholder="cth: rule_battery_issue" required>
                    </label>
                    <label>
                        Nama Rule <span class="required-mark">*</span>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="cth: Aturan Penurunan Baterai" required>
                    </label>
                    <label>
                        Kondisi Trigger (IF Premis) <span class="required-mark">*</span>
                        <select name="condition_fact_id" required>
                            <option value="">-- Pilih Fakta Kondisi --</option>
                            @foreach ($facts as $fact)
                                <option value="{{ $fact->id }}">{{ $fact->name }} ({{ $fact->code }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Kesimpulan (THEN Konklusi) <span class="required-mark">*</span>
                        <select name="conclusion_fact_id" required>
                            <option value="">-- Pilih Fakta Kesimpulan --</option>
                            @foreach ($facts as $fact)
                                <option value="{{ $fact->id }}">{{ $fact->name }} ({{ $fact->code }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Certainty Factor (0.00 – 1.00) <span class="required-mark">*</span>
                        <input type="number" step="0.01" min="0" max="1" name="certainty_factor" value="0.85" required>
                    </label>
                    <label>
                        Prioritas Evaluasi
                        <input type="number" min="0" max="1000" name="priority" value="0">
                    </label>
                    <label>
                        Klasifikasi Putusan
                        <select name="classification">
                            <option value="">-- Tidak Ada --</option>
                            <option value="layak">layak</option>
                            <option value="bersyarat">bersyarat</option>
                            <option value="tidak_direkomendasikan">tidak_direkomendasikan</option>
                            <option value="unverified">unverified</option>
                        </select>
                    </label>
                    <label>
                        Tingkat Risiko
                        <select name="risk_level">
                            <option value="">-- Tidak Ada --</option>
                            <option value="low">low (Rendah)</option>
                            <option value="medium">medium (Sedang)</option>
                            <option value="high">high (Tinggi)</option>
                            <option value="critical">critical (Kritis)</option>
                            <option value="unknown">unknown (Tidak Diketahui)</option>
                        </select>
                    </label>
                    <label class="checkbox-field">
                        <input type="checkbox" name="is_active" value="1" checked>
                        <span>Rule Aktif dalam Inferensi</span>
                    </label>
                </div>
                <label style="margin-top: 12px; display: block;">
                    Deskripsi Rule
                    <textarea name="description" rows="2" placeholder="Alasan pertimbangan teknis rule ini...">{{ old('description') }}</textarea>
                </label>
            </div>
            <footer class="modal-footer">
                <button type="button" class="button button-quiet" data-close-modal="modal-add-rule">Batal</button>
                <button type="submit" class="button button-accent">Simpan Rule</button>
            </footer>
        </form>
    </div>
</dialog>

<!-- Modals: Edit Tiap Fakta -->
@foreach ($facts as $fact)
    <dialog class="admin-modal" id="modal-edit-fact-{{ $fact->id }}">
        <div class="modal-container">
            <header class="modal-header">
                <div>
                    <span class="eyebrow">EDIT FAKTA</span>
                    <h3>Perbarui Fakta: {{ $fact->code }}</h3>
                </div>
                <button type="button" class="modal-close-btn" data-close-modal="modal-edit-fact-{{ $fact->id }}" aria-label="Tutup">&times;</button>
            </header>
            <form method="POST" action="{{ route('admin.knowledge-base.facts.update', $fact) }}">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-grid">
                        <label>
                            Kode Fakta <span class="required-mark">*</span>
                            <input type="text" name="code" value="{{ $fact->code }}" required>
                        </label>
                        <label>
                            Nama Fakta <span class="required-mark">*</span>
                            <input type="text" name="name" value="{{ $fact->name }}" required>
                        </label>
                        <label>
                            Klasifikasi
                            <select name="classification">
                                <option value="">-- Tidak Ada --</option>
                                <option value="layak" {{ $fact->classification === 'layak' ? 'selected' : '' }}>layak</option>
                                <option value="bersyarat" {{ $fact->classification === 'bersyarat' ? 'selected' : '' }}>bersyarat</option>
                                <option value="tidak_direkomendasikan" {{ $fact->classification === 'tidak_direkomendasikan' ? 'selected' : '' }}>tidak_direkomendasikan</option>
                                <option value="unverified" {{ $fact->classification === 'unverified' ? 'selected' : '' }}>unverified</option>
                            </select>
                        </label>
                        <label>
                            Tingkat Risiko
                            <select name="risk_level">
                                <option value="">-- Tidak Ada --</option>
                                <option value="low" {{ $fact->risk_level === 'low' ? 'selected' : '' }}>low</option>
                                <option value="medium" {{ $fact->risk_level === 'medium' ? 'selected' : '' }}>medium</option>
                                <option value="high" {{ $fact->risk_level === 'high' ? 'selected' : '' }}>high</option>
                                <option value="critical" {{ $fact->risk_level === 'critical' ? 'selected' : '' }}>critical</option>
                                <option value="unknown" {{ $fact->risk_level === 'unknown' ? 'selected' : '' }}>unknown</option>
                            </select>
                        </label>
                        <label class="checkbox-field">
                            <input type="checkbox" name="is_conclusion" value="1" {{ $fact->is_conclusion ? 'checked' : '' }}>
                            <span>Fakta Kesimpulan</span>
                        </label>
                        <label class="checkbox-field">
                            <input type="checkbox" name="is_active" value="1" {{ $fact->is_active ? 'checked' : '' }}>
                            <span>Fakta Aktif</span>
                        </label>
                    </div>
                    <label style="margin-top: 12px; display: block;">
                        Deskripsi
                        <textarea name="description" rows="2">{{ $fact->description }}</textarea>
                    </label>
                </div>
                <footer class="modal-footer">
                    <button type="button" class="button button-quiet" data-close-modal="modal-edit-fact-{{ $fact->id }}">Batal</button>
                    <button type="submit" class="button button-dark">Perbarui Fakta</button>
                </footer>
            </form>
        </div>
    </dialog>
@endforeach

<!-- Modals: Edit Tiap Rule -->
@foreach ($rules as $rule)
    @php
        $conditionFactId = $rule->conditions->first()?->fact_id;
    @endphp
    <dialog class="admin-modal" id="modal-edit-rule-{{ $rule->id }}">
        <div class="modal-container">
            <header class="modal-header">
                <div>
                    <span class="eyebrow">EDIT RULE</span>
                    <h3>Perbarui Rule: {{ $rule->code }}</h3>
                </div>
                <button type="button" class="modal-close-btn" data-close-modal="modal-edit-rule-{{ $rule->id }}" aria-label="Tutup">&times;</button>
            </header>
            <form method="POST" action="{{ route('admin.knowledge-base.rules.update', $rule) }}">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-grid">
                        <label>
                            Kode Rule <span class="required-mark">*</span>
                            <input type="text" name="code" value="{{ $rule->code }}" required>
                        </label>
                        <label>
                            Nama Rule <span class="required-mark">*</span>
                            <input type="text" name="name" value="{{ $rule->name }}" required>
                        </label>
                        <label>
                            Kondisi Trigger (IF) <span class="required-mark">*</span>
                            <select name="condition_fact_id" required>
                                @foreach ($facts as $fact)
                                    <option value="{{ $fact->id }}" {{ $conditionFactId == $fact->id ? 'selected' : '' }}>
                                        {{ $fact->name }} ({{ $fact->code }})
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Kesimpulan (THEN) <span class="required-mark">*</span>
                            <select name="conclusion_fact_id" required>
                                @foreach ($facts as $fact)
                                    <option value="{{ $fact->id }}" {{ $rule->conclusion_fact_id == $fact->id ? 'selected' : '' }}>
                                        {{ $fact->name }} ({{ $fact->code }})
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Certainty Factor (0.00 – 1.00) <span class="required-mark">*</span>
                            <input type="number" step="0.01" min="0" max="1" name="certainty_factor" value="{{ $rule->certainty_factor }}" required>
                        </label>
                        <label>
                            Prioritas
                            <input type="number" min="0" max="1000" name="priority" value="{{ $rule->priority }}">
                        </label>
                        <label>
                            Klasifikasi
                            <select name="classification">
                                <option value="">-- Tidak Ada --</option>
                                <option value="layak" {{ $rule->classification === 'layak' ? 'selected' : '' }}>layak</option>
                                <option value="bersyarat" {{ $rule->classification === 'bersyarat' ? 'selected' : '' }}>bersyarat</option>
                                <option value="tidak_direkomendasikan" {{ $rule->classification === 'tidak_direkomendasikan' ? 'selected' : '' }}>tidak_direkomendasikan</option>
                                <option value="unverified" {{ $rule->classification === 'unverified' ? 'selected' : '' }}>unverified</option>
                            </select>
                        </label>
                        <label>
                            Tingkat Risiko
                            <select name="risk_level">
                                <option value="">-- Tidak Ada --</option>
                                <option value="low" {{ $rule->risk_level === 'low' ? 'selected' : '' }}>low</option>
                                <option value="medium" {{ $rule->risk_level === 'medium' ? 'selected' : '' }}>medium</option>
                                <option value="high" {{ $rule->risk_level === 'high' ? 'selected' : '' }}>high</option>
                                <option value="critical" {{ $rule->risk_level === 'critical' ? 'selected' : '' }}>critical</option>
                                <option value="unknown" {{ $rule->risk_level === 'unknown' ? 'selected' : '' }}>unknown</option>
                            </select>
                        </label>
                        <label class="checkbox-field">
                            <input type="checkbox" name="is_active" value="1" {{ $rule->is_active ? 'checked' : '' }}>
                            <span>Rule Aktif</span>
                        </label>
                    </div>
                    <label style="margin-top: 12px; display: block;">
                        Deskripsi
                        <textarea name="description" rows="2">{{ $rule->description }}</textarea>
                    </label>
                </div>
                <footer class="modal-footer">
                    <button type="button" class="button button-quiet" data-close-modal="modal-edit-rule-{{ $rule->id }}">Batal</button>
                    <button type="submit" class="button button-accent">Perbarui Rule</button>
                </footer>
            </form>
        </div>
    </dialog>
@endforeach
