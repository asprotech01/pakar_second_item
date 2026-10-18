<div class="admin-tab-content {{ request('tab') === 'questions' ? 'is-active' : '' }}" id="tab-questions">
    <div class="tab-toolbar">
        <div>
            <h3>Instrumen Pemeriksaan & Kuesioner Inspeksi</h3>
            <p class="tab-toolbar-desc">Kelola kuesioner panduan teknis, kategori tahapan inspeksi, dan opsi jawaban beserta bobot Certainty Factor (CF).</p>
        </div>
        <div class="tab-toolbar-actions">
            <button type="button" class="button button-quiet" data-open-modal="modal-add-inspcat">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 14px; height: 14px;" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Tambah Kategori</span>
            </button>
            <button type="button" class="button button-dark" data-open-modal="modal-add-question">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 14px; height: 14px;" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Tambah Pertanyaan</span>
            </button>
            <button type="button" class="button button-accent" data-open-modal="modal-add-qoption">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 14px; height: 14px;" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Tambah Opsi</span>
            </button>
        </div>
    </div>

    <!-- Section 1: Inspection Categories -->
    <section class="admin-section-card">
        <div class="section-card-header">
            <div>
                <span class="eyebrow">TAHAPAN PEMERIKSAAN</span>
                <h4>Kategori Inspeksi ({{ $inspectionCategories->count() }})</h4>
            </div>
            <div class="table-search-wrap">
                <input type="text" class="table-search-input" placeholder="Cari kategori..." data-table-search="table-insp-categories">
            </div>
        </div>

        <div class="table-wrap">
            <table class="admin-table" id="table-insp-categories">
                <thead>
                    <tr>
                        <th style="width: 70px;">Urutan</th>
                        <th>Nama Kategori</th>
                        <th>Slug</th>
                        <th>Deskripsi</th>
                        <th style="width: 90px;">Status</th>
                        <th style="width: 130px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($inspectionCategories as $inspCat)
                        <tr>
                            <td>
                                <span class="badge badge-neutral">#{{ $inspCat->sort_order }}</span>
                            </td>
                            <td>
                                <strong>{{ $inspCat->name }}</strong>
                            </td>
                            <td>
                                <code class="code-badge">{{ $inspCat->slug }}</code>
                            </td>
                            <td>
                                <span class="text-muted">{{ $inspCat->description ?: '—' }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $inspCat->is_active ? 'badge-success' : 'badge-neutral' }}">
                                    {{ $inspCat->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div class="admin-actions-cell">
                                    <button type="button" class="btn-action-edit" data-open-modal="modal-edit-inspcat-{{ $inspCat->id }}" title="Edit Kategori">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.knowledge-base.inspection-categories.destroy', $inspCat) }}" class="inline" onsubmit="return confirm('Hapus kategori ini beserta pertanyaan di dalamnya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action-delete" title="Hapus Kategori">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-table-cell">Belum ada kategori inspeksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Section 2: Questions Table -->
    <section class="admin-section-card" style="margin-top: 24px;">
        <div class="section-card-header">
            <div>
                <span class="eyebrow">DAFTAR PERTANYAAN</span>
                <h4>Pertanyaan Inspeksi Perangkat ({{ $questions->count() }})</h4>
            </div>
            <div class="table-search-wrap">
                <input type="text" class="table-search-input" placeholder="Cari pertanyaan atau kode..." data-table-search="table-questions">
            </div>
        </div>

        <div class="table-wrap">
            <table class="admin-table" id="table-questions">
                <thead>
                    <tr>
                        <th style="width: 130px;">Kode</th>
                        <th>Teks Pertanyaan</th>
                        <th style="width: 150px;">Kategori</th>
                        <th style="width: 120px;">Tipe Input</th>
                        <th style="width: 80px;">Bobot</th>
                        <th style="width: 80px;">Status</th>
                        <th style="width: 130px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($questions as $q)
                        <tr>
                            <td>
                                <code class="code-badge">{{ $q->code }}</code>
                                <small class="text-muted d-block">Urutan: {{ $q->sort_order }}</small>
                            </td>
                            <td>
                                <strong>{{ $q->prompt }}</strong>
                                <small class="text-muted d-block">
                                    Target: {{ $q->deviceType?->name ?: 'Semua Tipe Perangkat' }} · {{ $q->is_required ? 'Wajib' : 'Opsional' }}
                                </small>
                            </td>
                            <td>
                                <span class="badge badge-purple">{{ $q->inspectionCategory?->name ?: '—' }}</span>
                            </td>
                            <td>
                                <span class="badge badge-neutral">{{ $q->input_type }}</span>
                            </td>
                            <td>
                                <span>{{ $q->completeness_weight }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $q->is_active ? 'badge-success' : 'badge-neutral' }}">
                                    {{ $q->is_active ? 'Aktif' : 'Off' }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div class="admin-actions-cell">
                                    <button type="button" class="btn-action-edit" data-open-modal="modal-edit-question-{{ $q->id }}" title="Edit Pertanyaan">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.knowledge-base.questions.destroy', $q) }}" class="inline" onsubmit="return confirm('Hapus pertanyaan ini beserta opsi jawabannya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action-delete" title="Hapus Pertanyaan">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-table-cell">Belum ada pertanyaan inspeksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Section 3: Question Options Table -->
    <section class="admin-section-card" style="margin-top: 24px;">
        <div class="section-card-header">
            <div>
                <span class="eyebrow">PILIHAN JAWABAN & BOBOT KEYAKINAN</span>
                <h4>Opsi Jawaban Pertanyaan ({{ $questionOptions->count() }})</h4>
            </div>
            <div class="table-search-wrap">
                <input type="text" class="table-search-input" placeholder="Cari opsi jawaban..." data-table-search="table-options">
            </div>
        </div>

        <div class="table-wrap">
            <table class="admin-table" id="table-options">
                <thead>
                    <tr>
                        <th style="width: 140px;">Pertanyaan Induk</th>
                        <th style="width: 120px;">Kode Opsi</th>
                        <th>Label Pilihan</th>
                        <th>Fakta Terkait</th>
                        <th style="width: 100px;">Nilai CF</th>
                        <th style="width: 80px;">Status</th>
                        <th style="width: 130px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($questionOptions as $opt)
                        <tr>
                            <td>
                                <code class="code-badge" title="{{ $opt->question?->prompt }}">{{ $opt->question?->code ?: '—' }}</code>
                            </td>
                            <td>
                                <code class="code-sm">{{ $opt->code }}</code>
                            </td>
                            <td>
                                <strong>{{ $opt->label }}</strong>
                                @if ($opt->value)
                                    <small class="text-muted d-block">Nilai: {{ $opt->value }}</small>
                                @endif
                            </td>
                            <td>
                                @if ($opt->fact)
                                    <span class="badge badge-info">{{ $opt->fact->name }} ({{ $opt->fact->code }})</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="cf-value">{{ number_format($opt->certainty_factor, 2) }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $opt->is_active ? 'badge-success' : 'badge-neutral' }}">
                                    {{ $opt->is_active ? 'Aktif' : 'Off' }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div class="admin-actions-cell">
                                    <button type="button" class="btn-action-edit" data-open-modal="modal-edit-qoption-{{ $opt->id }}" title="Edit Opsi">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.knowledge-base.question-options.destroy', $opt) }}" class="inline" onsubmit="return confirm('Hapus opsi jawaban ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action-delete" title="Hapus Opsi">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-table-cell">Belum ada opsi jawaban.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- ================= MODALS FOR INSPECTION ================= -->

<!-- Modal: Tambah Kategori Inspeksi -->
<dialog class="admin-modal" id="modal-add-inspcat">
    <div class="modal-container">
        <header class="modal-header">
            <div>
                <span class="eyebrow">FORM TAHAPAN</span>
                <h3>Tambah Kategori Inspeksi Baru</h3>
            </div>
            <button type="button" class="modal-close-btn" data-close-modal="modal-add-inspcat" aria-label="Tutup">&times;</button>
        </header>
        <form method="POST" action="{{ route('admin.knowledge-base.inspection-categories.store') }}">
            @csrf
            <div class="modal-body">
                <div class="form-grid">
                    <label>
                        Nama Kategori <span class="required-mark">*</span>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="cth: Layar & Sentuhan" required>
                    </label>
                    <label>
                        Slug
                        <input type="text" name="slug" value="{{ old('slug') }}" placeholder="cth: layar-sentuhan">
                    </label>
                    <label>
                        Urutan Tampil
                        <input type="number" min="0" max="1000" name="sort_order" value="1">
                    </label>
                    <label class="checkbox-field">
                        <input type="checkbox" name="is_active" value="1" checked>
                        <span>Kategori Aktif</span>
                    </label>
                </div>
                <label style="margin-top: 12px; display: block;">
                    Deskripsi Tahapan
                    <textarea name="description" rows="2" placeholder="Penjelasan bagian pemeriksaan ini...">{{ old('description') }}</textarea>
                </label>
            </div>
            <footer class="modal-footer">
                <button type="button" class="button button-quiet" data-close-modal="modal-add-inspcat">Batal</button>
                <button type="submit" class="button button-dark">Simpan Kategori</button>
            </footer>
        </form>
    </div>
</dialog>

<!-- Modal: Tambah Pertanyaan Baru -->
<dialog class="admin-modal" id="modal-add-question">
    <div class="modal-container">
        <header class="modal-header">
            <div>
                <span class="eyebrow">FORM PERTANYAAN</span>
                <h3>Tambah Pertanyaan Inspeksi Baru</h3>
            </div>
            <button type="button" class="modal-close-btn" data-close-modal="modal-add-question" aria-label="Tutup">&times;</button>
        </header>
        <form method="POST" action="{{ route('admin.knowledge-base.questions.store') }}">
            @csrf
            <div class="modal-body">
                <div class="form-grid">
                    <label>
                        Kategori Inspeksi <span class="required-mark">*</span>
                        <select name="inspection_category_id" required>
                            <option value="">-- Pilih Kategori --</option>
                            @foreach ($inspectionCategories as $inspCat)
                                <option value="{{ $inspCat->id }}">{{ $inspCat->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Target Tipe Perangkat
                        <select name="device_type_id">
                            <option value="">-- Berlaku untuk Semua Tipe --</option>
                            @foreach ($deviceTypes as $dType)
                                <option value="{{ $dType->id }}">{{ $dType->name }} ({{ $dType->platform }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Kode Pertanyaan <span class="required-mark">*</span>
                        <input type="text" name="code" value="{{ old('code') }}" placeholder="cth: q_screen_cracks" required>
                    </label>
                    <label>
                        Jenis Input <span class="required-mark">*</span>
                        <select name="input_type">
                            <option value="single_choice">single_choice (Pilihan Tunggal)</option>
                            <option value="multiple_choice">multiple_choice (Pilihan Ganda)</option>
                            <option value="boolean">boolean (Ya / Tidak)</option>
                            <option value="text">text (Teks Bebas)</option>
                            <option value="number">number (Angka)</option>
                        </select>
                    </label>
                    <label>
                        Bobot Kelengkapan <span class="required-mark">*</span>
                        <input type="number" step="0.01" min="0" max="100" name="completeness_weight" value="1.00" required>
                    </label>
                    <label>
                        Urutan Tampil
                        <input type="number" min="0" max="1000" name="sort_order" value="1">
                    </label>
                    <label class="checkbox-field">
                        <input type="checkbox" name="is_required" value="1" checked>
                        <span>Wajib Dijawab</span>
                    </label>
                    <label class="checkbox-field">
                        <input type="checkbox" name="is_active" value="1" checked>
                        <span>Pertanyaan Aktif</span>
                    </label>
                </div>
                <label style="margin-top: 12px; display: block;">
                    Teks Pertanyaan (Prompt) <span class="required-mark">*</span>
                    <textarea name="prompt" rows="2" placeholder="Tulis instruksi atau pertanyaan pemeriksaan fisik..." required>{{ old('prompt') }}</textarea>
                </label>
            </div>
            <footer class="modal-footer">
                <button type="button" class="button button-quiet" data-close-modal="modal-add-question">Batal</button>
                <button type="submit" class="button button-dark">Simpan Pertanyaan</button>
            </footer>
        </form>
    </div>
</dialog>

<!-- Modal: Tambah Opsi Jawaban Baru -->
<dialog class="admin-modal" id="modal-add-qoption">
    <div class="modal-container">
        <header class="modal-header">
            <div>
                <span class="eyebrow">FORM PILIHAN</span>
                <h3>Tambah Opsi Jawaban Baru</h3>
            </div>
            <button type="button" class="modal-close-btn" data-close-modal="modal-add-qoption" aria-label="Tutup">&times;</button>
        </header>
        <form method="POST" action="{{ route('admin.knowledge-base.question-options.store') }}">
            @csrf
            <div class="modal-body">
                <div class="form-grid">
                    <label>
                        Pertanyaan Induk <span class="required-mark">*</span>
                        <select name="question_id" required>
                            <option value="">-- Pilih Pertanyaan --</option>
                            @foreach ($questions as $q)
                                <option value="{{ $q->id }}">{{ $q->code }} — {{ Str::limit($q->prompt, 50) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Fakta Terkait (Trigger)
                        <select name="fact_id">
                            <option value="">-- Tidak Terkait Fakta --</option>
                            @foreach ($facts as $fact)
                                <option value="{{ $fact->id }}">{{ $fact->name }} ({{ $fact->code }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Kode Opsi <span class="required-mark">*</span>
                        <input type="text" name="code" value="{{ old('code') }}" placeholder="cth: opt_crack_major" required>
                    </label>
                    <label>
                        Label Pilihan <span class="required-mark">*</span>
                        <input type="text" name="label" value="{{ old('label') }}" placeholder="cth: Layar Retak / Pecah Parah" required>
                    </label>
                    <label>
                        Nilai Opsi
                        <input type="text" name="value" value="{{ old('value') }}" placeholder="cth: retak_parah">
                    </label>
                    <label>
                        Certainty Factor (0.00 – 1.00) <span class="required-mark">*</span>
                        <input type="number" step="0.01" min="0" max="1" name="certainty_factor" value="1.00" required>
                    </label>
                    <label>
                        Urutan Tampil
                        <input type="number" min="0" max="1000" name="sort_order" value="1">
                    </label>
                    <label class="checkbox-field">
                        <input type="checkbox" name="is_active" value="1" checked>
                        <span>Opsi Aktif</span>
                    </label>
                </div>
            </div>
            <footer class="modal-footer">
                <button type="button" class="button button-quiet" data-close-modal="modal-add-qoption">Batal</button>
                <button type="submit" class="button button-accent">Simpan Opsi Jawaban</button>
            </footer>
        </form>
    </div>
</dialog>

<!-- Modals: Edit Tiap Kategori Inspeksi -->
@foreach ($inspectionCategories as $inspCat)
    <dialog class="admin-modal" id="modal-edit-inspcat-{{ $inspCat->id }}">
        <div class="modal-container">
            <header class="modal-header">
                <div>
                    <span class="eyebrow">EDIT TAHAPAN</span>
                    <h3>Perbarui: {{ $inspCat->name }}</h3>
                </div>
                <button type="button" class="modal-close-btn" data-close-modal="modal-edit-inspcat-{{ $inspCat->id }}" aria-label="Tutup">&times;</button>
            </header>
            <form method="POST" action="{{ route('admin.knowledge-base.inspection-categories.update', $inspCat) }}">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-grid">
                        <label>
                            Nama Kategori <span class="required-mark">*</span>
                            <input type="text" name="name" value="{{ $inspCat->name }}" required>
                        </label>
                        <label>
                            Slug
                            <input type="text" name="slug" value="{{ $inspCat->slug }}">
                        </label>
                        <label>
                            Urutan
                            <input type="number" min="0" max="1000" name="sort_order" value="{{ $inspCat->sort_order }}">
                        </label>
                        <label class="checkbox-field">
                            <input type="checkbox" name="is_active" value="1" {{ $inspCat->is_active ? 'checked' : '' }}>
                            <span>Kategori Aktif</span>
                        </label>
                    </div>
                    <label style="margin-top: 12px; display: block;">
                        Deskripsi
                        <textarea name="description" rows="2">{{ $inspCat->description }}</textarea>
                    </label>
                </div>
                <footer class="modal-footer">
                    <button type="button" class="button button-quiet" data-close-modal="modal-edit-inspcat-{{ $inspCat->id }}">Batal</button>
                    <button type="submit" class="button button-dark">Perbarui Kategori</button>
                </footer>
            </form>
        </div>
    </dialog>
@endforeach

<!-- Modals: Edit Tiap Pertanyaan -->
@foreach ($questions as $q)
    <dialog class="admin-modal" id="modal-edit-question-{{ $q->id }}">
        <div class="modal-container">
            <header class="modal-header">
                <div>
                    <span class="eyebrow">EDIT PERTANYAAN</span>
                    <h3>Perbarui: {{ $q->code }}</h3>
                </div>
                <button type="button" class="modal-close-btn" data-close-modal="modal-edit-question-{{ $q->id }}" aria-label="Tutup">&times;</button>
            </header>
            <form method="POST" action="{{ route('admin.knowledge-base.questions.update', $q) }}">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-grid">
                        <label>
                            Kategori Inspeksi <span class="required-mark">*</span>
                            <select name="inspection_category_id" required>
                                @foreach ($inspectionCategories as $inspCat)
                                    <option value="{{ $inspCat->id }}" {{ $q->inspection_category_id == $inspCat->id ? 'selected' : '' }}>
                                        {{ $inspCat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Target Tipe Perangkat
                            <select name="device_type_id">
                                <option value="">-- Semua Tipe --</option>
                                @foreach ($deviceTypes as $dType)
                                    <option value="{{ $dType->id }}" {{ $q->device_type_id == $dType->id ? 'selected' : '' }}>
                                        {{ $dType->name }} ({{ $dType->platform }})
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Kode Pertanyaan <span class="required-mark">*</span>
                            <input type="text" name="code" value="{{ $q->code }}" required>
                        </label>
                        <label>
                            Jenis Input <span class="required-mark">*</span>
                            <select name="input_type">
                                <option value="single_choice" {{ $q->input_type === 'single_choice' ? 'selected' : '' }}>single_choice</option>
                                <option value="multiple_choice" {{ $q->input_type === 'multiple_choice' ? 'selected' : '' }}>multiple_choice</option>
                                <option value="boolean" {{ $q->input_type === 'boolean' ? 'selected' : '' }}>boolean</option>
                                <option value="text" {{ $q->input_type === 'text' ? 'selected' : '' }}>text</option>
                                <option value="number" {{ $q->input_type === 'number' ? 'selected' : '' }}>number</option>
                            </select>
                        </label>
                        <label>
                            Bobot Kelengkapan <span class="required-mark">*</span>
                            <input type="number" step="0.01" min="0" max="100" name="completeness_weight" value="{{ $q->completeness_weight }}" required>
                        </label>
                        <label>
                            Urutan Tampil
                            <input type="number" min="0" max="1000" name="sort_order" value="{{ $q->sort_order }}">
                        </label>
                        <label class="checkbox-field">
                            <input type="checkbox" name="is_required" value="1" {{ $q->is_required ? 'checked' : '' }}>
                            <span>Wajib Dijawab</span>
                        </label>
                        <label class="checkbox-field">
                            <input type="checkbox" name="is_active" value="1" {{ $q->is_active ? 'checked' : '' }}>
                            <span>Pertanyaan Aktif</span>
                        </label>
                    </div>
                    <label style="margin-top: 12px; display: block;">
                        Teks Pertanyaan <span class="required-mark">*</span>
                        <textarea name="prompt" rows="2" required>{{ $q->prompt }}</textarea>
                    </label>
                </div>
                <footer class="modal-footer">
                    <button type="button" class="button button-quiet" data-close-modal="modal-edit-question-{{ $q->id }}">Batal</button>
                    <button type="submit" class="button button-dark">Perbarui Pertanyaan</button>
                </footer>
            </form>
        </div>
    </dialog>
@endforeach

<!-- Modals: Edit Tiap Opsi Jawaban -->
@foreach ($questionOptions as $opt)
    <dialog class="admin-modal" id="modal-edit-qoption-{{ $opt->id }}">
        <div class="modal-container">
            <header class="modal-header">
                <div>
                    <span class="eyebrow">EDIT PILIHAN</span>
                    <h3>Perbarui Opsi: {{ $opt->code }}</h3>
                </div>
                <button type="button" class="modal-close-btn" data-close-modal="modal-edit-qoption-{{ $opt->id }}" aria-label="Tutup">&times;</button>
            </header>
            <form method="POST" action="{{ route('admin.knowledge-base.question-options.update', $opt) }}">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-grid">
                        <label>
                            Pertanyaan Induk <span class="required-mark">*</span>
                            <select name="question_id" required>
                                @foreach ($questions as $q)
                                    <option value="{{ $q->id }}" {{ $opt->question_id == $q->id ? 'selected' : '' }}>
                                        {{ $q->code }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Fakta Terkait
                            <select name="fact_id">
                                <option value="">-- Tidak Terkait Fakta --</option>
                                @foreach ($facts as $fact)
                                    <option value="{{ $fact->id }}" {{ $opt->fact_id == $fact->id ? 'selected' : '' }}>
                                        {{ $fact->name }} ({{ $fact->code }})
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Kode Opsi <span class="required-mark">*</span>
                            <input type="text" name="code" value="{{ $opt->code }}" required>
                        </label>
                        <label>
                            Label Opsi <span class="required-mark">*</span>
                            <input type="text" name="label" value="{{ $opt->label }}" required>
                        </label>
                        <label>
                            Nilai Opsi
                            <input type="text" name="value" value="{{ $opt->value }}">
                        </label>
                        <label>
                            Certainty Factor (0.00 – 1.00) <span class="required-mark">*</span>
                            <input type="number" step="0.01" min="0" max="1" name="certainty_factor" value="{{ $opt->certainty_factor }}" required>
                        </label>
                        <label>
                            Urutan Tampil
                            <input type="number" min="0" max="1000" name="sort_order" value="{{ $opt->sort_order }}">
                        </label>
                        <label class="checkbox-field">
                            <input type="checkbox" name="is_active" value="1" {{ $opt->is_active ? 'checked' : '' }}>
                            <span>Opsi Aktif</span>
                        </label>
                    </div>
                </div>
                <footer class="modal-footer">
                    <button type="button" class="button button-quiet" data-close-modal="modal-edit-qoption-{{ $opt->id }}">Batal</button>
                    <button type="submit" class="button button-accent">Perbarui Opsi</button>
                </footer>
            </form>
        </div>
    </dialog>
@endforeach
