<div class="admin-tab-content {{ request('tab') === 'experts' ? 'is-active' : '' }}" id="tab-experts">
    <div class="tab-toolbar">
        <div>
            <h3>Panel Pakar & Validasi Aturan</h3>
            <p class="tab-toolbar-desc">Kelola profil pakar perangkat keras dan lakukan verifikasi bobot keyakinan (Certainty Factor) pada aturan.</p>
        </div>
        <div class="tab-toolbar-actions">
            <button type="button" class="button button-dark" data-open-modal="modal-add-expert">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 14px; height: 14px;" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Tambah Pakar</span>
            </button>
        </div>
    </div>

    <!-- Section 1: Experts Table -->
    <section class="admin-section-card">
        <div class="section-card-header">
            <div>
                <span class="eyebrow">DATA PAKAR</span>
                <h4>Daftar Pakar Terdaftar ({{ $experts->count() }})</h4>
            </div>
            <div class="table-search-wrap">
                <input type="text" class="table-search-input" placeholder="Cari nama atau afiliasi..." data-table-search="table-experts">
            </div>
        </div>

        <div class="table-wrap">
            <table class="admin-table" id="table-experts">
                <thead>
                    <tr>
                        <th>Nama Pakar</th>
                        <th>Email</th>
                        <th>Afiliasi / Organisasi</th>
                        <th>Kredensial / Keahlian</th>
                        <th style="width: 90px;">Status</th>
                        <th style="width: 130px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($experts as $expert)
                        <tr>
                            <td>
                                <strong>{{ $expert->name }}</strong>
                            </td>
                            <td>
                                <span class="text-muted">{{ $expert->email ?: '—' }}</span>
                            </td>
                            <td>
                                <span>{{ $expert->affiliation ?: 'Independen' }}</span>
                            </td>
                            <td>
                                <span class="badge badge-info">{{ $expert->credentials ?: 'Teknisi Gadget' }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $expert->is_active ? 'badge-success' : 'badge-neutral' }}">
                                    {{ $expert->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div class="admin-actions-cell">
                                    <button type="button" class="btn-action-edit" data-open-modal="modal-edit-expert-{{ $expert->id }}" title="Edit Data Pakar">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.knowledge-base.experts.destroy', $expert) }}" class="inline" onsubmit="return confirm('Yakin ingin menghapus data pakar ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action-delete" title="Hapus Pakar">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-table-cell">Belum ada profil pakar yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Section 2: Rule Validations Table -->
    <section class="admin-section-card" style="margin-top: 24px;">
        <div class="section-card-header">
            <div>
                <span class="eyebrow">VERIFIKASI & VALIDASI ATURAN</span>
                <h4>Status Validasi Rule oleh Pakar</h4>
            </div>
            <div class="table-search-wrap">
                <input type="text" class="table-search-input" placeholder="Cari rule..." data-table-search="table-validations">
            </div>
        </div>

        <div class="table-wrap">
            <table class="admin-table" id="table-validations">
                <thead>
                    <tr>
                        <th style="width: 130px;">Kode Rule</th>
                        <th>Nama Rule</th>
                        <th style="width: 100px;">CF Dasar</th>
                        <th>Pakar Penilai</th>
                        <th style="width: 140px;">Status Validasi</th>
                        <th style="width: 120px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rules as $rule)
                        <tr>
                            <td>
                                <code class="code-badge">{{ $rule->code }}</code>
                            </td>
                            <td>
                                <strong>{{ $rule->name }}</strong>
                                <small class="text-muted d-block">
                                    Kesimpulan: {{ $rule->conclusion?->name ?: '—' }}
                                </small>
                            </td>
                            <td>
                                <span class="cf-value">{{ number_format($rule->certainty_factor, 2) }}</span>
                            </td>
                            <td>
                                @if ($rule->experts->isNotEmpty())
                                    <div class="expert-tags-list">
                                        @foreach ($rule->experts as $exp)
                                            <span class="badge badge-purple" title="CF: {{ $exp->pivot->certainty_factor }} · {{ $exp->pivot->notes ?: 'Tidak ada catatan' }}">
                                                {{ $exp->name }} (CF: {{ number_format((float) $exp->pivot->certainty_factor, 2) }})
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-muted">Belum ada pakar yang memvalidasi</span>
                                @endif
                            </td>
                            <td>
                                @if ($rule->experts->isNotEmpty())
                                    <span class="badge badge-success">✓ Tervalidasi</span>
                                @else
                                    <span class="badge badge-warning">⏳ Menunggu Validasi</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <button type="button" class="btn-action-edit" data-open-modal="modal-validate-rule-{{ $rule->id }}" title="Validasi Rule">
                                    Validasi
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-table-cell">Belum ada rule untuk divalidasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- ================= MODALS FOR EXPERTS ================= -->

<!-- Modal: Tambah Pakar Baru -->
<dialog class="admin-modal" id="modal-add-expert">
    <div class="modal-container">
        <header class="modal-header">
            <div>
                <span class="eyebrow">FORM PAKAR</span>
                <h3>Tambah Profil Pakar Baru</h3>
            </div>
            <button type="button" class="modal-close-btn" data-close-modal="modal-add-expert" aria-label="Tutup">&times;</button>
        </header>
        <form method="POST" action="{{ route('admin.knowledge-base.experts.store') }}">
            @csrf
            <div class="modal-body">
                <div class="form-grid">
                    <label>
                        Nama Pakar <span class="required-mark">*</span>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="cth: Ir. Budi Santoso, M.Kom" required>
                    </label>
                    <label>
                        Alamat Email
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="cth: pakar@gadgetlab.id">
                    </label>
                    <label>
                        Afiliasi / Tempat Kerja
                        <input type="text" name="affiliation" value="{{ old('affiliation') }}" placeholder="cth: Lab Diagnostik Gadget Indonesia">
                    </label>
                    <label>
                        Kredensial / Sertifikasi
                        <input type="text" name="credentials" value="{{ old('credentials') }}" placeholder="cth: Apple Certified Mac Technician, Master Hardware">
                    </label>
                    <label class="checkbox-field">
                        <input type="checkbox" name="is_active" value="1" checked>
                        <span>Pakar Aktif</span>
                    </label>
                </div>
            </div>
            <footer class="modal-footer">
                <button type="button" class="button button-quiet" data-close-modal="modal-add-expert">Batal</button>
                <button type="submit" class="button button-dark">Simpan Pakar</button>
            </footer>
        </form>
    </div>
</dialog>

<!-- Modals: Edit Tiap Pakar -->
@foreach ($experts as $expert)
    <dialog class="admin-modal" id="modal-edit-expert-{{ $expert->id }}">
        <div class="modal-container">
            <header class="modal-header">
                <div>
                    <span class="eyebrow">EDIT PAKAR</span>
                    <h3>Perbarui Data: {{ $expert->name }}</h3>
                </div>
                <button type="button" class="modal-close-btn" data-close-modal="modal-edit-expert-{{ $expert->id }}" aria-label="Tutup">&times;</button>
            </header>
            <form method="POST" action="{{ route('admin.knowledge-base.experts.update', $expert) }}">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-grid">
                        <label>
                            Nama Pakar <span class="required-mark">*</span>
                            <input type="text" name="name" value="{{ $expert->name }}" required>
                        </label>
                        <label>
                            Alamat Email
                            <input type="email" name="email" value="{{ $expert->email }}">
                        </label>
                        <label>
                            Afiliasi / Organisasi
                            <input type="text" name="affiliation" value="{{ $expert->affiliation }}">
                        </label>
                        <label>
                            Kredensial / Keahlian
                            <input type="text" name="credentials" value="{{ $expert->credentials }}">
                        </label>
                        <label class="checkbox-field">
                            <input type="checkbox" name="is_active" value="1" {{ $expert->is_active ? 'checked' : '' }}>
                            <span>Pakar Aktif</span>
                        </label>
                    </div>
                </div>
                <footer class="modal-footer">
                    <button type="button" class="button button-quiet" data-close-modal="modal-edit-expert-{{ $expert->id }}">Batal</button>
                    <button type="submit" class="button button-dark">Perbarui Data</button>
                </footer>
            </form>
        </div>
    </dialog>
@endforeach

<!-- Modals: Validasi Rule oleh Pakar -->
@foreach ($rules as $rule)
    <dialog class="admin-modal" id="modal-validate-rule-{{ $rule->id }}">
        <div class="modal-container">
            <header class="modal-header">
                <div>
                    <span class="eyebrow">VALIDASI PAKAR</span>
                    <h3>Verifikasi Rule: {{ $rule->code }}</h3>
                </div>
                <button type="button" class="modal-close-btn" data-close-modal="modal-validate-rule-{{ $rule->id }}" aria-label="Tutup">&times;</button>
            </header>
            <form method="POST" action="{{ route('admin.knowledge-base.rules.validate', ['rule' => $rule->id]) }}">
                @csrf
                <div class="modal-body">
                    <div class="rule-preview-box">
                        <strong>{{ $rule->name }} ({{ $rule->code }})</strong>
                        <p class="text-muted" style="margin: 4px 0 0; font-size: 11px;">
                            Kesimpulan: {{ $rule->conclusion?->name }} (CF Dasar Sistem: {{ number_format($rule->certainty_factor, 2) }})
                        </p>
                    </div>

                    <div class="form-grid" style="margin-top: 16px;">
                        <label>
                            Pilih Pakar Penilai <span class="required-mark">*</span>
                            <select name="expert_id" required>
                                <option value="">-- Pilih Pakar --</option>
                                @foreach ($experts as $expert)
                                    <option value="{{ $expert->id }}">
                                        {{ $expert->name }} {{ $expert->credentials ? '('.$expert->credentials.')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            CF Validasi Pakar (0.00 – 1.00) <span class="required-mark">*</span>
                            <input type="number" step="0.01" min="0" max="1" name="certainty_factor" value="{{ $rule->certainty_factor }}" required>
                        </label>
                    </div>
                    <label style="margin-top: 12px; display: block;">
                        Catatan & Rationale Pakar
                        <textarea name="notes" rows="3" placeholder="Masukkan justifikasi teknis atau rujukan diagnosa pakar..."></textarea>
                    </label>
                </div>
                <footer class="modal-footer">
                    <button type="button" class="button button-quiet" data-close-modal="modal-validate-rule-{{ $rule->id }}">Batal</button>
                    <button type="submit" class="button button-dark">Simpan Validasi Pakar</button>
                </footer>
            </form>
        </div>
    </dialog>
@endforeach
