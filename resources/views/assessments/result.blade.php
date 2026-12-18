@extends('layouts.app')

@php
    $result = $assessmentSession->result;
    $classificationLabels = [
        'layak' => 'Layak dipertimbangkan',
        'bersyarat' => 'Perlu pemeriksaan lanjutan',
        'tidak_direkomendasikan' => 'Tidak direkomendasikan',
        'unverified' => 'Belum cukup terverifikasi',
    ];
    $riskLabels = ['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi', 'critical' => 'Kritis', 'unknown' => 'Belum diketahui'];
@endphp

@section('title', 'Hasil asesmen | Tilik')

@section('content')
<div class="page-wrap result-page">
    <div class="breadcrumbs"><a href="{{ route('dashboard') }}">Ruang kerja</a><span>/</span><a href="{{ route('assessments.history') }}">Riwayat</a><span>/</span><span>Hasil asesmen</span></div>
    <section class="result-header">
        <div>
            <p class="eyebrow">HASIL EVALUASI <span class="eyebrow-rule"></span> #{{ str_pad((string) $assessmentSession->id, 5, '0', STR_PAD_LEFT) }}</p>
            <h1>{{ $assessmentSession->device?->name ?: (data_get($assessmentSession->device_details, 'label') ?: $assessmentSession->deviceType->name) }}</h1>
            <p class="intro-copy">
                @if ($assessmentSession->device)
                    {{ $assessmentSession->device->manufacturer_name ?: 'Merek tidak tersedia' }} <span class="copy-dot">·</span>
                @endif
                {{ $assessmentSession->deviceType->name }} <span class="copy-dot">·</span> {{ $result->evaluated_at?->format('d M Y, H:i') }}
            </p>
            @if ($assessmentSession->storage_variant)
                <p class="intro-copy"><strong>Storage:</strong> {{ $assessmentSession->storage_variant }}</p>
            @endif
            @if ($assessmentSession->device?->image_url && filter_var($assessmentSession->device->image_url, FILTER_VALIDATE_URL) && in_array(parse_url($assessmentSession->device->image_url, PHP_URL_SCHEME), ['http', 'https'], true))
                <img class="assessment-device-image" src="{{ $assessmentSession->device->image_url }}" alt="Gambar {{ $assessmentSession->device->name }}" loading="lazy">
            @endif
        </div>
        <a class="button button-quiet" href="{{ route('dashboard') }}">← Ruang kerja</a>
    </section>

    <section class="verdict-band verdict-{{ $result->classification }}">
        <div class="verdict-symbol" aria-hidden="true">{{ $result->classification === 'layak' ? '✓' : ($result->classification === 'unverified' ? '?' : '!') }}</div>
        <div class="verdict-copy"><p class="eyebrow">KESIMPULAN SISTEM</p><h2>{{ $classificationLabels[$result->classification] ?? str_replace('_', ' ', $result->classification) }}</h2>
            <p>{{ $result->threshold_met ? 'Ambang keyakinan dan kelengkapan data terpenuhi.' : 'Kesimpulan belum melewati ambang keyakinan atau kelengkapan data.' }}</p>
        </div>
        <div class="verdict-risk"><span>TINGKAT RISIKO</span><strong>{{ $riskLabels[$result->risk_level] ?? $result->risk_level }}</strong></div>
    </section>

    <section class="result-metrics">
        <article class="score-panel score-confidence">
            <div class="score-heading"><span>CONFIDENCE</span><span class="score-mark">CF</span></div>
            <strong class="score-number">{{ number_format($result->confidence_score, 0) }}<small>%</small></strong>
            <div class="score-track"><span style="width: {{ min(100, max(0, $result->confidence_score)) }}%"></span></div>
            <p>Confidence diagnosis memakai CF dari rule terkuat yang mendukung kesimpulan, bukan penjumlahan semua temuan.</p>
            @if ($result->combined_support_score !== null)
                <p>Dukungan gabungan rule untuk diagnosis ini: {{ number_format($result->combined_support_score, 2) }}% (CF gabungan, bukan probabilitas).</p>
            @endif
            <p>Ambang minimum kelulusan (pengaturan tipe perangkat): {{ number_format(($result->confidence_threshold ?? 0) * 100, 0) }}%. Nilai ini batas pembanding, bukan hasil perhitungan.</p>
        </article>
        <article class="score-panel score-completeness">
            <div class="score-heading"><span>DATA COMPLETENESS</span><span class="score-mark score-mark-orange">DATA</span></div>
            <strong class="score-number">{{ number_format($result->data_completeness, 0) }}<small>%</small></strong>
            <div class="score-track"><span style="width: {{ min(100, max(0, $result->data_completeness)) }}%"></span></div>
            <p>Kelengkapan pemeriksaan wajib. Ambang perangkat: {{ number_format(($result->completeness_threshold ?? 0) * 100, 0) }}%.</p>
        </article>
    </section>

    @if (! empty($result->unverified_data))
        <section class="report-section unverified-section">
            <div class="section-heading"><div><p class="eyebrow">PERLU DIVERIFIKASI <span class="eyebrow-rule"></span> {{ count($result->unverified_data) }}</p><h2>Data belum terverifikasi</h2></div></div>
            <div class="unverified-list">
                @foreach ($result->unverified_data as $item)
                    <div class="unverified-row"><span class="unknown-badge">?</span><span><strong>{{ $item['question'] }}</strong><small>{{ match ($item['reason']) { 'not_answered' => 'Belum dijawab', 'not_tested' => 'Belum diperiksa', 'source_unknown' => 'Sumber bukti belum diketahui', default => 'Kondisi belum diketahui' } }}</small></span><span class="source-tag">{{ str_replace('_', ' ', $item['source']) }}</span></div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="report-grid">
        <section class="report-section rules-section">
            <div class="section-heading"><div><p class="eyebrow">JEJAK INFERENSI <span class="eyebrow-rule"></span> {{ count($result->active_rules ?? []) }}</p><h2>Rules yang aktif</h2></div></div>
            @forelse ($result->active_rules ?? [] as $index => $rule)
                <article class="rule-row"><span class="rule-number">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span><div><h3>{{ $rule['name'] }}</h3><p>{{ $rule['description'] }}</p><small>{{ $rule['code'] }} <span>→</span> {{ $rule['conclusion'] }}</small>@if (! empty($rule['experts']))<small class="rule-experts">CF ahli: {{ implode(', ', array_column($rule['experts'], 'name')) }}</small>@endif</div><span class="rule-cf">{{ number_format($rule['certainty_factor'] * 100, 0) }}%<small>CF RULE</small></span></article>
            @empty
                <div class="empty-report">Tidak ada rule kesimpulan yang aktif. Lengkapi pemeriksaan yang belum diketahui untuk memperoleh penilaian.</div>
            @endforelse
        </section>

        <section class="report-section factors-section">
            <div class="section-heading"><div><p class="eyebrow">BUKTI PEMERIKSAAN <span class="eyebrow-rule"></span> {{ count($result->contributing_factors ?? []) }}</p><h2>Faktor penyebab</h2></div></div>
            @forelse ($result->contributing_factors ?? [] as $factor)
                <div class="factor-row"><span class="factor-dot {{ ($factor['certainty_factor'] ?? 0) >= 0.7 ? 'factor-strong' : '' }}"></span><span class="factor-copy"><strong>{{ $factor['fact'] ?? $factor['question'] ?? $factor['fact_code'] }}</strong><small>{{ $factor['answer'] ?? str_replace('_', ' ', $factor['source'] ?? '') }}</small></span><span class="factor-cf">{{ number_format(($factor['certainty_factor'] ?? 0) * 100, 0) }}%</span></div>
            @empty
                <div class="empty-report">Belum ada bukti yang dapat berkontribusi pada kesimpulan.</div>
            @endforelse
        </section>
    </div>

    @if (! empty($result->recommendations))
        <section class="report-section recommendation-section">
            <div class="section-heading"><div><p class="eyebrow">LANGKAH BERIKUTNYA <span class="eyebrow-rule"></span> {{ count($result->recommendations) }}</p><h2>Saran pemeriksaan</h2></div></div>
            <div class="recommendation-grid">
                @foreach ($result->recommendations as $recommendation)
                    <article class="recommendation-item"><span class="recommendation-index">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><div><h3>{{ $recommendation['title'] }}</h3><p>{{ $recommendation['body'] }}</p></div></article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($repairCostEstimates['has_issues'])
        <section class="report-section repair-estimate-section">
            <div class="section-heading"><div><p class="eyebrow">Estimasi perbaikan <span class="eyebrow-rule"></span> {{ $repairCostEstimates['entries']->count() }}</p><h2>Komponen yang perlu ditangani</h2></div></div>
            <div class="estimate-list">
                @foreach ($repairCostEstimates['entries'] as $estimate)
                    <article class="recommendation-item estimate-item">
                        <span class="recommendation-index">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <div>
                            <h3>{{ $estimate->issue_name }}</h3>
                            <p>{{ $estimate->description }}</p>
                        </div>
                        <span class="estimate-price">Rp{{ number_format((float) $estimate->minimum_cost, 0, ',', '.') }} – Rp{{ number_format((float) $estimate->maximum_cost, 0, ',', '.') }}</span>
                    </article>
                @endforeach
            </div>
            @if ($repairCostEstimates['has_unavailable'])
                <p>Estimasi biaya perbaikan belum tersedia</p>
            @endif
        </section>
    @endif

    <section class="report-section purchase-cost-section">
        <div class="section-heading"><div><p class="eyebrow">RINGKASAN BIAYA <span class="eyebrow-rule"></span></p><h2>Perkiraan biaya perangkat</h2></div></div>
        <div class="purchase-cost-grid">
            <article class="purchase-cost-card">
                <span>Harga Beli</span>
                @if ($purchaseEvaluation['has_purchase_price'])
                    <strong>Rp {{ number_format((float) $purchaseEvaluation['purchase_price'], 2, ',', '.') }}</strong>
                @else
                    <p>Harga beli belum tersedia.</p>
                @endif
            </article>
            <article class="purchase-cost-card">
                <span>Estimasi Total Perbaikan</span>
                @if ($purchaseEvaluation['has_repair_estimate'])
                    <strong>Rp {{ number_format((float) $purchaseEvaluation['repair_cost_min'], 2, ',', '.') }} – Rp {{ number_format((float) $purchaseEvaluation['repair_cost_max'], 2, ',', '.') }}</strong>
                    @if ($purchaseEvaluation['repair_estimate_status'] === 'no_repairable_issues')
                        <p>Tidak ada kerusakan berbiaya teridentifikasi.</p>
                    @endif
                @else
                    <p>Estimasi biaya perbaikan belum tersedia.</p>
                @endif
            </article>
            <article class="purchase-cost-card purchase-cost-total">
                <span>Total Biaya Efektif</span>
                @if ($purchaseEvaluation['effective_cost_min'] !== null)
                    <strong>Rp {{ number_format((float) $purchaseEvaluation['effective_cost_min'], 2, ',', '.') }} – Rp {{ number_format((float) $purchaseEvaluation['effective_cost_max'], 2, ',', '.') }}</strong>
                @elseif (! $purchaseEvaluation['has_purchase_price'])
                    <p>Total biaya efektif belum dapat dihitung karena harga beli belum tersedia.</p>
                @else
                    <p>Total biaya efektif belum dapat dihitung karena estimasi biaya perbaikan belum tersedia.</p>
                @endif
            </article>
        </div>
    </section>
    <section class="report-section market-value-section">
        <div class="section-heading"><div><p class="eyebrow">DATA PEMBANDING <span class="eyebrow-rule"></span></p><h2>Nilai Pasar</h2></div></div>
        @if ($marketValue !== null)
            <article class="purchase-cost-card market-value-card">
                <strong>Rp {{ number_format((float) $marketValue->market_price_min, 2, ',', '.') }} – Rp {{ number_format((float) $marketValue->market_price_max, 2, ',', '.') }}</strong>
                @if ($marketValue->storage_variant || $marketValue->condition)
                    <p>{{ collect([$marketValue->storage_variant, $marketValue->condition])->filter()->implode(' · ') }}</p>
                @endif
                
@if ($marketValue->isAiGenerated())
    <div class="market-source-details">
        <span class="market-source-label">
            Estimasi Gemini AI
        </span>

        <p>
            Diperbarui:
            {{ $marketValue->created_at?->format('d M Y') ?? '-' }}
        </p>

        @if ($marketValue->expires_at)
            <p>
                Berlaku hingga:
                {{ $marketValue->expires_at->format('d M Y') }}
            </p>
        @endif

        <div class="market-source-notice">
            Harga merupakan estimasi indikatif AI dan belum
            diverifikasi terhadap harga pasar aktual.
        </div>
    </div>
@else
    @if ($marketValue->source)
        <p>Sumber: {{ $marketValue->source }}</p>
    @endif

    @if ($marketValue->observed_at)
        <p>
            Diamati:
            {{ $marketValue->observed_at->format('d M Y') }}
        </p>
    @endif
@endif

            </article>
        @else
            @if ($assessmentSession->device && $assessmentSession->storage_variant)
                <p>Belum tersedia untuk varian {{ $assessmentSession->storage_variant }}.</p>
                @php
                    $availableMarketValues = $assessmentSession->device->marketValues
                        ->whereNotNull('storage_variant')
                        ->sortBy('storage_variant')
                        ->values();
                @endphp
                @if ($availableMarketValues->isNotEmpty())
                    <p>Varian yang tersedia:</p>
                    <div class="purchase-cost-grid">
                        @foreach ($availableMarketValues as $availableMarketValue)
                            <article class="purchase-cost-card market-value-card">
                                <strong>{{ $availableMarketValue->storage_variant }}</strong>
                                <p>Rp {{ number_format((float) $availableMarketValue->market_price_min, 2, ',', '.') }} – Rp {{ number_format((float) $availableMarketValue->market_price_max, 2, ',', '.') }}</p>
                                @if ($availableMarketValue->condition)
                                    <p>{{ $availableMarketValue->condition }}</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @else
                    <p>Nilai pasar belum tersedia</p>
                @endif
            @else
                <p>Nilai pasar belum tersedia</p>
            @endif
        @endif
    </section>

    <section class="purchase-evaluation-panel">
        <div class="purchase-evaluation-heading">
            <div>
                <p class="eyebrow">LAPISAN KEPUTUSAN EKONOMI</p>
                <h2>Evaluasi Pembelian</h2>
            </div>
            @if ($purchaseRecommendation['recommendation'] !== null)
                <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                    @if ($purchaseRecommendation['overall_grade'] !== null)
                    @php
                        $gradeBadge = match ($purchaseRecommendation['overall_grade'] ?? '') {
                            'GRADE_A' => ['label' => 'GRADE A · SANGAT LAYAK', 'class' => 'badge-success'],
                            'GRADE_B' => ['label' => 'GRADE B · BERSYARAT', 'class' => 'badge-warning'],
                            default => ['label' => 'GRADE C · RISIKO TINGGI', 'class' => 'badge-danger'],
                        };
                    @endphp
                    <span class="badge {{ $gradeBadge['class'] }}" style="padding: 5px 10px; font-size: 10px; letter-spacing: 0.5px;">{{ $gradeBadge['label'] }}</span>
                    @endif
                    <span class="purchase-evaluation-status">{{ $purchaseRecommendation['recommendation'] }}</span>
                </div>
            @endif
        </div>
        <div class="purchase-evaluation-details">
            <p><strong>Diagnosis teknis:</strong> {{ $classificationLabels[$purchaseRecommendation['diagnosis']] ?? str_replace('_', ' ', $purchaseRecommendation['diagnosis'] ?? 'Belum diketahui') }}</p>
            @if ($purchaseRecommendation['certainty_factor'] !== null)
                <p><strong>CF diagnosis:</strong> {{ number_format($purchaseRecommendation['certainty_factor'], 0) }}% <span class="purchase-evaluation-note">(keyakinan diagnosis, bukan probabilitas kelayakan pembelian)</span></p>
            @endif
            @if (! $purchaseRecommendation['economic_available'])
                <p class="purchase-evaluation-reason">Evaluasi ekonomi belum dapat dilakukan karena data harga belum lengkap.</p>
                @if ($purchaseRecommendation['recommendation'] !== null)
                    <p>{{ $purchaseRecommendation['reason'] }}</p>
                @endif
            @else
                <p class="purchase-evaluation-reason">{{ $purchaseRecommendation['reason'] }}</p>
            @endif


            @if ($purchaseRecommendation['economic_provisional'] ?? false)
                <div class="economic-provisional-notice">
                    <strong>Evaluasi ekonomi sementara</strong>

                    <p>
                        Referensi harga perangkat belum terverifikasi
                        terhadap harga pasar aktual.
                    </p>

                    <p>
                        Bandingkan harga dengan perangkat sejenis sebelum
                        mengambil keputusan pembelian.
                        Diagnosis teknis dan Certainty Factor tetap
                        berdasarkan hasil pemeriksaan sistem pakar.
                    </p>
                </div>
            @endif


            
            @if (
                ! empty($purchaseRecommendation['target_offer_price'])
                && $purchaseRecommendation['recommendation'] === 'BERSYARAT'
            )   
                <div class="safe-offer-box">
                    <span class="safe-offer-label">
                        TARGET HARGA PENAWARAN
                    </span>

                    <strong class="safe-offer-amount">
                        Rp {{ number_format(
                            (float) $purchaseRecommendation['target_offer_price'],
                            0,
                            ',',
                            '.'
                        ) }}
                    </strong>

                    <p>
                        Target penawaran telah memperhitungkan estimasi
                        biaya perbaikan maksimum dan margin penghematan.
                    </p>

                    @if ($purchaseRecommendation['market_value_is_ai_estimated'] ?? false)
                        <div class="safe-offer-margin">
                            Margin kehati-hatian tambahan:
                            {{ number_format(
                                config('purchase_economics.ai_estimation_safety_margin', 0.10) * 100,
                                0
                            ) }}%
                        </div>

                        <p>
                            Gunakan nominal ini sebagai acuan negosiasi
                            sementara, bukan jaminan keuntungan.
                        </p>
                    @endif
                </div>
            @endif


            @if (! empty($purchaseRecommendation['has_compound_defects']))
                <div class="compound-defect-alert" style="margin-top: 14px; padding: 12px 16px; border-radius: 12px; background: rgba(225, 29, 72, 0.08); border: 1px solid rgba(225, 29, 72, 0.3);">
                    <strong style="color: var(--tech-rose); display: block; font-size: 12px; margin-bottom: 2px;">⚠️ Peringatan Kerusakan Majemuk (Compound Defects):</strong>
                    <span style="font-size: 11.5px; color: var(--ink);">
                        Perangkat terdeteksi memiliki {{ $purchaseRecommendation['defect_count'] }} komponen bermasalah. Menggabungkan banyak perbaikan minor sering memicu komplikasi kelistrikan dan biaya tersembunyi. Sebaiknya cari unit lain yang lebih sehat.
                    </span>
                </div>
            @endif
        </div>
    </section>
    @php
        $purchaseSuggestion = match ($purchaseRecommendation['recommendation']) {
            'LAYAK' => [
                'title' => 'DIREKOMENDASIKAN UNTUK DIBELI',
                'reason' => 'Berdasarkan evaluasi sistem, total biaya efektif lebih baik daripada nilai pasar. '.$purchaseRecommendation['reason'],
            ],
            'BERSYARAT' => $purchaseRecommendation['economic_available']
                ? [
                    'title' => 'PERTIMBANGKAN SEBELUM MEMBELI',
                    'reason' => $purchaseRecommendation['reason'],
                ]
                : [
                    'title' => 'LENGKAPI INFORMASI SEBELUM MEMBELI',
                    'reason' => 'Nilai pasar atau harga belum cukup lengkap untuk melakukan perbandingan ekonomi.',
                ],
            'TIDAK LAYAK' => [
                'title' => 'SEBAIKNYA TIDAK DIBELI',
                'reason' => $purchaseRecommendation['reason'],
            ],
            default => null,
        };
    @endphp
    @if ($purchaseSuggestion !== null)
        <section class="purchase-evaluation-panel">
            <div class="purchase-evaluation-heading">
                <div>
                    <p class="eyebrow">SARAN BERDASARKAN EVALUASI SISTEM</p>
                    <h2>Saran Pembelian</h2>
                </div>
            </div>
            <div class="purchase-evaluation-details">
                <p class="purchase-evaluation-status">{{ $purchaseSuggestion['title'] }}</p>
                <p class="purchase-evaluation-reason">{{ $purchaseSuggestion['reason'] }}</p>
            </div>
        </section>
    @endif

    <section class="report-section ai-evaluation-section">
        @php
            $currentAiProvider = ($aiEvaluation['provider_name'] ?? null) ?: ($aiProviderName ?? 'Gemini');
        @endphp
        <div class="section-heading">
            <div>
                <p class="eyebrow">ANALISIS TAMBAHAN <span class="eyebrow-rule"></span></p>
                <h2>Analisis AI {{ $currentAiProvider }}</h2>
            </div>
            <span class="source-tag">Pendapat tambahan · bukan pengganti hasil sistem</span>
        </div>

        @if ($aiEvaluation === null)
            <p>Analisis AI bersifat opsional. Jika diminta, ringkasan hasil asesmen akan dikirim ke {{ $currentAiProvider }} untuk mendapatkan pendapat tambahan.</p>
            <form method="POST" action="{{ route('assessments.ai-analysis', $assessmentSession) }}" data-loading-form>
                @csrf
                <div class="ai-loading-panel" data-ai-loading-panel role="status" aria-live="polite" hidden>
                    <span class="ai-loading-mark" aria-hidden="true">✳</span>
                    <div><strong>AI sedang menganalisis perangkat</strong><p>Meninjau hasil pemeriksaan dan ringkasan ekonomi. Proses ini mungkin perlu beberapa saat.</p></div>
                    <span class="ui-spinner" aria-hidden="true"></span>
                </div>
                <button class="button button-quiet" type="submit" data-loading-label="Mengirim permintaan…">
                    <span data-submit-label>Minta analisis AI</span><span data-submit-spinner class="ui-spinner ui-spinner-button" aria-hidden="true" hidden></span>
                </button>
            </form>
        @elseif ($aiEvaluation['status'] === 'available')
            @php
                $aiAssessmentLabels = [
                    'POTENTIALLY_WORTHWHILE' => 'Berpotensi layak',
                    'WORTHWHILE_WITH_REPAIRS' => 'Layak dibeli dengan catatan perbaikan',
                    'NEGOTIATE_OR_REVIEW' => 'Negosiasi atau tinjau ulang',
                    'NOT_ECONOMICALLY_ATTRACTIVE' => 'Kurang menarik secara ekonomi',
                    'INSUFFICIENT_INFORMATION' => 'Informasi belum cukup',
                    'REVIEW_REQUIRED' => 'Perlu tinjauan',
                ];
                $aiConsistencyLabels = [
                    'AGREES' => 'Sejalan dengan hasil sistem',
                    'DISAGREES' => 'Berbeda dari hasil sistem — perlu ditinjau',
                    'REVIEW_REQUIRED' => 'Perlu tinjauan manusia',
                ];
                $aiAnalysis = $aiEvaluation['analysis'];
            @endphp
            @php
                $aiTone = match ($aiAnalysis['overall_assessment']) {
                    'POTENTIALLY_WORTHWHILE' => 'positive',
                    'NOT_ECONOMICALLY_ATTRACTIVE' => 'negative',
                    default => 'caution',
                };
                $rupiah = static fn ($value) => 'Rp' . number_format((float) $value, 0, ',', '.');
                $range = static fn ($min, $max) => $min === null || $max === null ? 'Belum tersedia' : $rupiah($min) . ' – ' . $rupiah($max);
                $aiCosts = [
                    'Harga penawaran' => $purchaseEvaluation['has_purchase_price'] ? $rupiah($purchaseEvaluation['purchase_price']) : 'Belum tersedia',
                    'Estimasi perbaikan' => $purchaseEvaluation['has_repair_estimate'] ? $range($purchaseEvaluation['repair_cost_min'], $purchaseEvaluation['repair_cost_max']) : 'Belum tersedia',
                    'Total estimasi pengeluaran' => $range($purchaseEvaluation['effective_cost_min'], $purchaseEvaluation['effective_cost_max']),
                    'Kisaran harga pasar' => $marketValue ? $range($marketValue->market_price_min, $marketValue->market_price_max) : 'Belum tersedia',
                ];
                // Format only known monetary amounts, after AI validation.
                $moneyMap = [];
                foreach ([$purchaseEvaluation['purchase_price'] ?? null, $purchaseEvaluation['repair_cost_min'] ?? null, $purchaseEvaluation['repair_cost_max'] ?? null, $purchaseEvaluation['effective_cost_min'] ?? null, $purchaseEvaluation['effective_cost_max'] ?? null, $marketValue?->market_price_min, $marketValue?->market_price_max] as $amount) {
                    if (is_numeric($amount) && (float) $amount >= 1000 && floor((float) $amount) === (float) $amount) {
                        $moneyMap[number_format((float) $amount, 0, '.', '')] = $rupiah($amount);
                    }
                }
                $formatAi = static fn ($text) => preg_replace_callback('/(?<![\p{L}\d.,])(?:Rp\s*)?(\d+)(?:\.00)?(?![\p{L}\d]|[.,]\d)/iu', static fn ($m) => $moneyMap[$m[1]] ?? $m[0], $text);
            @endphp
            <article class="ai-report">
                <header class="ai-verdict ai-tone-{{ $aiTone }}">
                    <div class="ai-verdict-top">
                        <div><p class="eyebrow">REKOMENDASI PEMBELIAN</p><h3>{{ $aiAssessmentLabels[$aiAnalysis['overall_assessment']] }}</h3></div>
                        <span class="ai-consistency {{ $aiAnalysis['consistency_status'] === 'AGREES' ? 'ai-agrees' : '' }}">{{ $aiConsistencyLabels[$aiAnalysis['consistency_status']] }}</span>
                    </div>
                    <p>{{ $formatAi($aiAnalysis['summary']) }}</p>
                </header>
                <section class="ai-block">
                    <h4>Apakah harganya sepadan?</h4>
                    <div class="ai-cost-grid">
                        @foreach ($aiCosts as $label => $value)
                            <div class="ai-cost"><span>{{ $label }}</span><strong>{{ $value }}</strong></div>
                        @endforeach
                    </div>
                    <p class="ai-data-note">Rincian biaya berasal dari hasil sistem, bukan perkiraan baru AI.</p>
                    <p>{{ $formatAi($aiAnalysis['economic_analysis']) }}</p>
                </section>
                <section class="ai-block">
                    <h4>Bagaimana kondisi perangkat ini?</h4>
                    <p>{{ $formatAi($aiAnalysis['technical_analysis']) }}</p>
                </section>
                <div class="ai-factor-grid">
                    @foreach (['supporting_factors' => ['Kelebihan perangkat', 'positive', '✓'], 'concerns' => ['Kekurangan dan risiko', 'caution', '!'], 'missing_information' => ['Informasi yang belum tersedia', 'neutral', '?']] as $key => [$heading, $tone, $symbol])
                        @if (! empty($aiAnalysis[$key]))
                            <section class="ai-factor ai-tone-{{ $tone }}">
                                <h4>{{ $heading }}</h4>
                                <ul>@foreach ($aiAnalysis[$key] as $item)<li><span aria-hidden="true">{{ $symbol }}</span><span>{{ $formatAi($item) }}</span></li>@endforeach</ul>
                            </section>
                        @endif
                    @endforeach
                </div>
                @if (! empty($aiAnalysis['recommended_actions']))
                    <section class="ai-block"><h4>Saran sebelum membeli</h4><ol class="ai-steps">
                        @foreach ($aiAnalysis['recommended_actions'] as $item)<li><span aria-hidden="true">{{ $loop->iteration }}</span><span>{{ $formatAi($item) }}</span></li>@endforeach
                    </ol></section>
                @endif
                @if (! empty($aiAnalysis['limitations']))
                    <details class="ai-limitations"><summary>Catatan dan batasan analisis</summary><ul>@foreach ($aiAnalysis['limitations'] as $item)<li>{{ $formatAi($item) }}</li>@endforeach</ul></details>
                @endif
                <footer class="ai-meta">{{ $currentAiProvider }} · {{ $aiEvaluation['model'] }} @if (! empty($aiEvaluation['generated_at'])) · {{ $aiEvaluation['generated_at'] }} @endif</footer>
            </article>
        @else
            @php
                $aiUnavailableMessages = [
                    'not_configured' => "Analisis AI belum tersedia. Konfigurasikan kredensial {$currentAiProvider} di server untuk mengaktifkannya.",
                    'rate_limited' => "{$currentAiProvider} sedang membatasi permintaan. Hasil sistem pakar dan evaluasi ekonomi tetap tersedia.",
                    'provider_error' => "{$currentAiProvider} tidak dapat menyelesaikan analisis saat ini. Hasil deterministik tetap tersedia.",
                    'network_error' => "{$currentAiProvider} tidak dapat dijangkau atau waktu permintaan habis. Hasil deterministik tetap tersedia.",
                    'timeout' => 'Analisis AI melewati batas waktu tunggu. Coba muat ulang halaman sebentar lagi; hasil deterministik tetap tersedia.',
                    'invalid_response' => "{$currentAiProvider} mengembalikan respons yang tidak dapat digunakan. Hasil deterministik tetap tersedia.",
                    'invalid_format' => "Format JSON dari {$currentAiProvider} tidak terbaca. Tunggu sebentar lalu coba lagi; hasil deterministik tetap tersedia.",
                    'invalid_schema' => "{$currentAiProvider} belum mengembalikan semua bagian analisis yang diwajibkan. Tunggu sebentar lalu coba lagi; hasil deterministik tetap tersedia.",
                    'unsupported_numeric_claim' => 'Respons AI memuat angka yang tidak tersedia dalam hasil asesmen, sehingga ditolak. Hasil deterministik tetap tersedia.',
                    'unsupported_reference' => 'Respons AI menyebut kode temuan yang tidak tercatat pada asesmen, sehingga ditolak.',
                    'unsupported_claim' => 'Respons AI memuat klaim yang tidak dapat diverifikasi dari hasil asesmen, sehingga ditolak.',
                    'invalid_context' => 'Konteks analisis tidak dapat disiapkan. Hasil deterministik tetap tersedia.',
                    'invalid_configuration' => "Pengaturan timeout {$currentAiProvider} tidak valid. Hasil deterministik tetap tersedia.",
                    'analysis_in_progress' => 'Analisis AI untuk asesmen ini sedang diproses. Muat ulang halaman beberapa saat lagi.',
                ];
            @endphp
            <p role="status">{{ $aiUnavailableMessages[$aiEvaluation['reason']] ?? 'Analisis AI sementara tidak tersedia. Hasil deterministik tetap tersedia.' }}</p>
            <form method="POST" action="{{ route('assessments.ai-analysis', $assessmentSession) }}" data-loading-form>
                @csrf
                <div class="ai-loading-panel" data-ai-loading-panel role="status" aria-live="polite" hidden>
                    <span class="ai-loading-mark" aria-hidden="true">✳</span>
                    <div><strong>AI sedang menganalisis perangkat</strong><p>Meninjau hasil pemeriksaan dan ringkasan ekonomi. Proses ini mungkin perlu beberapa saat.</p></div>
                    <span class="ui-spinner" aria-hidden="true"></span>
                </div>
                <button class="button button-quiet" type="submit" data-loading-label="Mengirim permintaan…">
                    <span data-submit-label>Coba analisis AI lagi</span><span data-submit-spinner class="ui-spinner ui-spinner-button" aria-hidden="true" hidden></span>
                </button>
            </form>
        @endif
    </section>

    @if (! empty($purchaseRecommendation['buyer_safety_checklist']))
        <section class="report-section buyer-checklist-section" style="margin-top: 28px;">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">PANDUAN TRANSAKSI AMAN <span class="eyebrow-rule"></span> COD PROTOCOL</p>
                    <h2>Checklist Verifikasi Fisik Sebelum Membayar</h2>
                </div>
            </div>
            <div class="buyer-safety-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px;">
                @foreach ($purchaseRecommendation['buyer_safety_checklist'] as $step)
                    <article class="purchase-cost-card" style="border-radius: 14px; padding: 16px 18px; border-left: 3px solid #059669;">
                        <span style="color: #059669; font-weight: 700; font-size: 10px; letter-spacing: 1px;">LANGKAH {{ $step['step'] }}</span>
                        <strong style="margin: 6px 0 4px; font-size: 13px; color: var(--ink);">{{ $step['title'] }}</strong>
                        <p style="margin: 0; font-size: 11px; line-height: 1.6; color: var(--muted);">{{ $step['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
