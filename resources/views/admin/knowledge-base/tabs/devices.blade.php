<div class="admin-tab-content {{ request('tab') === 'devices' ? 'is-active' : '' }}" id="tab-devices">
    <div class="tab-toolbar">
        <div>
            <h3>Kategori & Tipe Perangkat Gadget</h3>
            <p class="tab-toolbar-desc">Kelola klasifikasi gadget (Smartphone, Tablet, dll.) serta konfigurasi ambang batas kelulusan teknis (threshold).</p>
        </div>
        <div class="tab-toolbar-actions">
            <button type="button" class="button button-dark" data-open-modal="modal-add-device-cat">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 14px; height: 14px;" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Tambah Kategori</span>
            </button>
            <button type="button" class="button button-accent" data-open-modal="modal-add-device-type">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 14px; height: 14px;" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Tambah Tipe Perangkat</span>
            </button>
        </div>
    </div>

    <!-- Section 1: Device Categories Table -->
    <section class="admin-section-card">
        <div class="section-card-header">
            <div>
                <span class="eyebrow">KATALOG KATEGORI</span>
                <h4>Kategori Perangkat ({{ $deviceCategories->count() }})</h4>
            </div>
            <div class="table-search-wrap">
                <input type="text" class="table-search-input" placeholder="Cari nama kategori..." data-table-search="table-device-categories">
            </div>
        </div>

        <div class="table-wrap">
            <table class="admin-table" id="table-device-categories">
                <thead>
                    <tr>
                        <th>Nama Kategori</th>
                        <th>Slug Sistem</th>
                        <th>Deskripsi</th>
                        <th style="width: 90px;">Status</th>
                        <th style="width: 130px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($deviceCategories as $category)
                        <tr>
                            <td>
                                <strong>{{ $category->name }}</strong>
                            </td>
                            <td>
                                <code class="code-badge">{{ $category->slug }}</code>
                            </td>
                            <td>
                                <span class="text-muted">{{ $category->description ?: '—' }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $category->is_active ? 'badge-success' : 'badge-neutral' }}">
                                    {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div class="admin-actions-cell">
                                    <button type="button" class="btn-action-edit" data-open-modal="modal-edit-devcat-{{ $category->id }}" title="Edit Kategori">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.knowledge-base.device-categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Hapus kategori ini beserta tipe perangkat di dalamnya?')">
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
                            <td colspan="5" class="empty-table-cell">Belum ada kategori perangkat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Section 2: Device Types Table -->
    <section class="admin-section-card" style="margin-top: 24px;">
        <div class="section-card-header">
            <div>
                <span class="eyebrow">PROFIL INFERENSI</span>
                <h4>Tipe Perangkat & Ambang Kelulusan ({{ $deviceTypes->count() }})</h4>
            </div>
            <div class="table-search-wrap">
                <input type="text" class="table-search-input" placeholder="Cari tipe atau platform..." data-table-search="table-device-types">
            </div>
        </div>

        <div class="table-wrap">
            <table class="admin-table" id="table-device-types">
                <thead>
                    <tr>
                        <th>Nama Tipe Perangkat</th>
                        <th>Kategori</th>
                        <th style="width: 120px;">Platform</th>
                        <th style="width: 180px;">Ambang Batas (Threshold)</th>
                        <th style="width: 90px;">Status</th>
                        <th style="width: 130px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($deviceTypes as $type)
                        <tr>
                            <td>
                                <strong>{{ $type->name }}</strong>
                                <small class="text-muted d-block">{{ $type->slug }}</small>
                            </td>
                            <td>
                                <span>{{ $type->category?->name ?: '—' }}</span>
                            </td>
                            <td>
                                @if (strtolower($type->platform) === 'ios')
                                    <span class="badge badge-purple">iOS / Apple</span>
                                @elseif (strtolower($type->platform) === 'android')
                                    <span class="badge badge-success">Android</span>
                                @else
                                    <span class="badge badge-neutral">{{ strtoupper($type->platform) }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="threshold-cell">
                                    <small>Confidence: <strong>{{ number_format($type->confidence_threshold * 100, 0) }}%</strong></small>
                                    <small>Kelengkapan: <strong>{{ number_format($type->completeness_threshold * 100, 0) }}%</strong></small>
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $type->is_active ? 'badge-success' : 'badge-neutral' }}">
                                    {{ $type->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div class="admin-actions-cell">
                                    <button type="button" class="btn-action-edit" data-open-modal="modal-edit-devtype-{{ $type->id }}" title="Edit Tipe">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.knowledge-base.device-types.destroy', $type) }}" class="inline" onsubmit="return confirm('Hapus tipe perangkat ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action-delete" title="Hapus Tipe">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-table-cell">Belum ada tipe perangkat terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- ================= MODALS FOR DEVICES ================= -->

<!-- Modal: Tambah Kategori Perangkat -->
<dialog class="admin-modal" id="modal-add-device-cat">
    <div class="modal-container">
        <header class="modal-header">
            <div>
                <span class="eyebrow">FORM KATEGORI</span>
                <h3>Tambah Kategori Perangkat Baru</h3>
            </div>
            <button type="button" class="modal-close-btn" data-close-modal="modal-add-device-cat" aria-label="Tutup">&times;</button>
        </header>
        <form method="POST" action="{{ route('admin.knowledge-base.device-categories.store') }}">
            @csrf
            <div class="modal-body">
                <div class="form-grid">
                    <label>
                        Nama Kategori <span class="required-mark">*</span>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="cth: Smartphone" required>
                    </label>
                    <label>
                        Slug
                        <input type="text" name="slug" value="{{ old('slug') }}" placeholder="cth: smartphone">
                    </label>
                    <label class="checkbox-field">
                        <input type="checkbox" name="is_active" value="1" checked>
                        <span>Kategori Aktif</span>
                    </label>
                </div>
                <label style="margin-top: 12px; display: block;">
                    Deskripsi Kategori
                    <textarea name="description" rows="2" placeholder="Keterangan kategori perangkat...">{{ old('description') }}</textarea>
                </label>
            </div>
            <footer class="modal-footer">
                <button type="button" class="button button-quiet" data-close-modal="modal-add-device-cat">Batal</button>
                <button type="submit" class="button button-dark">Simpan Kategori</button>
            </footer>
        </form>
    </div>
</dialog>

<!-- Modal: Tambah Tipe Perangkat -->
<dialog class="admin-modal" id="modal-add-device-type">
    <div class="modal-container">
        <header class="modal-header">
            <div>
                <span class="eyebrow">FORM TIPE PERANGKAT</span>
                <h3>Tambah Tipe Perangkat Baru</h3>
            </div>
            <button type="button" class="modal-close-btn" data-close-modal="modal-add-device-type" aria-label="Tutup">&times;</button>
        </header>
        <form method="POST" action="{{ route('admin.knowledge-base.device-types.store') }}">
            @csrf
            <div class="modal-body">
                <div class="form-grid">
                    <label>
                        Kategori Induk <span class="required-mark">*</span>
                        <select name="device_category_id" required>
                            <option value="">-- Pilih Kategori --</option>
                            @foreach ($deviceCategories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Nama Tipe <span class="required-mark">*</span>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="cth: iPhone" required>
                    </label>
                    <label>
                        Platform <span class="required-mark">*</span>
                        <input type="text" name="platform" value="{{ old('platform') }}" placeholder="cth: ios atau android" required>
                    </label>
                    <label>
                        Slug
                        <input type="text" name="slug" value="{{ old('slug') }}" placeholder="cth: iphone">
                    </label>
                    <label>
                        Confidence Threshold (0.00 – 1.00) <span class="required-mark">*</span>
                        <input type="number" step="0.01" min="0" max="1" name="confidence_threshold" value="0.60" required>
                    </label>
                    <label>
                        Completeness Threshold (0.00 – 1.00) <span class="required-mark">*</span>
                        <input type="number" step="0.01" min="0" max="1" name="completeness_threshold" value="0.70" required>
                    </label>
                    <label class="checkbox-field">
                        <input type="checkbox" name="is_active" value="1" checked>
                        <span>Tipe Perangkat Aktif</span>
                    </label>
                </div>
            </div>
            <footer class="modal-footer">
                <button type="button" class="button button-quiet" data-close-modal="modal-add-device-type">Batal</button>
                <button type="submit" class="button button-accent">Simpan Tipe Perangkat</button>
            </footer>
        </form>
    </div>
</dialog>

<!-- Modals: Edit Tiap Kategori -->
@foreach ($deviceCategories as $category)
    <dialog class="admin-modal" id="modal-edit-devcat-{{ $category->id }}">
        <div class="modal-container">
            <header class="modal-header">
                <div>
                    <span class="eyebrow">EDIT KATEGORI</span>
                    <h3>Perbarui: {{ $category->name }}</h3>
                </div>
                <button type="button" class="modal-close-btn" data-close-modal="modal-edit-devcat-{{ $category->id }}" aria-label="Tutup">&times;</button>
            </header>
            <form method="POST" action="{{ route('admin.knowledge-base.device-categories.update', $category) }}">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-grid">
                        <label>
                            Nama Kategori <span class="required-mark">*</span>
                            <input type="text" name="name" value="{{ $category->name }}" required>
                        </label>
                        <label>
                            Slug
                            <input type="text" name="slug" value="{{ $category->slug }}">
                        </label>
                        <label class="checkbox-field">
                            <input type="checkbox" name="is_active" value="1" {{ $category->is_active ? 'checked' : '' }}>
                            <span>Kategori Aktif</span>
                        </label>
                    </div>
                    <label style="margin-top: 12px; display: block;">
                        Deskripsi
                        <textarea name="description" rows="2">{{ $category->description }}</textarea>
                    </label>
                </div>
                <footer class="modal-footer">
                    <button type="button" class="button button-quiet" data-close-modal="modal-edit-devcat-{{ $category->id }}">Batal</button>
                    <button type="submit" class="button button-dark">Perbarui Kategori</button>
                </footer>
            </form>
        </div>
    </dialog>
@endforeach

<!-- Modals: Edit Tiap Tipe Perangkat -->
@foreach ($deviceTypes as $type)
    <dialog class="admin-modal" id="modal-edit-devtype-{{ $type->id }}">
        <div class="modal-container">
            <header class="modal-header">
                <div>
                    <span class="eyebrow">EDIT TIPE PERANGKAT</span>
                    <h3>Perbarui: {{ $type->name }}</h3>
                </div>
                <button type="button" class="modal-close-btn" data-close-modal="modal-edit-devtype-{{ $type->id }}" aria-label="Tutup">&times;</button>
            </header>
            <form method="POST" action="{{ route('admin.knowledge-base.device-types.update', $type) }}">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-grid">
                        <label>
                            Kategori Induk <span class="required-mark">*</span>
                            <select name="device_category_id" required>
                                @foreach ($deviceCategories as $cat)
                                    <option value="{{ $cat->id }}" {{ $type->device_category_id == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Nama Tipe <span class="required-mark">*</span>
                            <input type="text" name="name" value="{{ $type->name }}" required>
                        </label>
                        <label>
                            Platform <span class="required-mark">*</span>
                            <input type="text" name="platform" value="{{ $type->platform }}" required>
                        </label>
                        <label>
                            Slug
                            <input type="text" name="slug" value="{{ $type->slug }}">
                        </label>
                        <label>
                            Confidence Threshold (0.00 – 1.00) <span class="required-mark">*</span>
                            <input type="number" step="0.01" min="0" max="1" name="confidence_threshold" value="{{ $type->confidence_threshold }}" required>
                        </label>
                        <label>
                            Completeness Threshold (0.00 – 1.00) <span class="required-mark">*</span>
                            <input type="number" step="0.01" min="0" max="1" name="completeness_threshold" value="{{ $type->completeness_threshold }}" required>
                        </label>
                        <label class="checkbox-field">
                            <input type="checkbox" name="is_active" value="1" {{ $type->is_active ? 'checked' : '' }}>
                            <span>Tipe Aktif</span>
                        </label>
                    </div>
                </div>
                <footer class="modal-footer">
                    <button type="button" class="button button-quiet" data-close-modal="modal-edit-devtype-{{ $type->id }}">Batal</button>
                    <button type="submit" class="button button-accent">Perbarui Tipe</button>
                </footer>
            </form>
        </div>
    </dialog>
@endforeach
