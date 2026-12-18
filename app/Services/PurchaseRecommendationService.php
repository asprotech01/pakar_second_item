<?php

namespace App\Services;

use App\Models\AssessmentResult;
use App\Models\MarketValue;

class PurchaseRecommendationService
{
    /**
     * @param  array{
     *     has_purchase_price: bool,
     *     has_repair_estimate: bool,
     *     effective_cost_min: ?string,
     *     effective_cost_max: ?string,
     *     repair_estimate_status?: string,
     * }  $effectiveCost
     * @return array{
     *     recommendation: ?string,
     *     reason: string,
     *     diagnosis: ?string,
     *     certainty_factor: ?float,
     *     economic_available: bool,
     *     effective_cost_min: ?string,
     *     effective_cost_max: ?string,
     *     market_value_min: ?string,
     *     market_value_max: ?string,
     *     decision_status: string,
     *     technical_blocker: bool,
     *     market_value_fresh: bool,
     * }
     */
    public function evaluate(
        AssessmentResult $assessmentResult,
        array $effectiveCost,
        ?MarketValue $marketValue
    ): array {
        $effectiveCostMin = $effectiveCost['effective_cost_min'];
        $effectiveCostMax = $effectiveCost['effective_cost_max'];
        $marketValueMin = $marketValue?->market_price_min;
        $marketValueMax = $marketValue?->market_price_max;

        $missingEconomicData = $this->missingEconomicData($effectiveCost, $marketValue);
        $economicAvailable = empty($missingEconomicData);
        $technicalBlocker = $this->hasTechnicalBlocker($assessmentResult);
        $marketValueFresh = $this->isMarketValueFresh($marketValue);
        $isAiEstimated = $marketValue?->isAiGenerated() ?? false;

        $economicProvisional = $economicAvailable && (
            $isAiEstimated || $marketValue?->observed_at === null
        );

        $decisionStatus = 'INSUFFICIENT_ECONOMIC_DATA';
        $recommendation = null;
        $reason = 'Evaluasi ekonomi belum dapat dilakukan karena data harga belum lengkap.';

        $defectCount = collect($assessmentResult->contributing_factors ?? [])
            ->filter(fn ($factor) => str_ends_with((string) ($factor['fact_code'] ?? ''), '_issue'))
            ->count();
        $maxToleratedIssues = (int) config('purchase_economics.max_tolerated_issues', 2);
        $hasCompoundDefects = $defectCount > $maxToleratedIssues;

       
        
if (
    $assessmentResult->classification === 'tidak_direkomendasikan'
    || $technicalBlocker
) {
    $recommendation = 'TIDAK LAYAK';

    $reason = 'Kondisi teknis atau keamanan perangkat tidak '
        . 'memenuhi persyaratan pembelian.';

    $decisionStatus = 'NOT_ECONOMICAL';

} elseif ($assessmentResult->classification === 'unverified' || $assessmentResult->confidence_score === 0.0) {
    $recommendation = 'BERSYARAT';
    $reason = 'Bukti pemeriksaan belum cukup untuk menentukan kelayakan. Selesaikan pemeriksaan sebelum menetapkan grade.';
    $decisionStatus = 'INSUFFICIENT_TECHNICAL_DATA';

} elseif ($hasCompoundDefects) {
    $recommendation = 'TIDAK LAYAK';

    $reason = "Perangkat memiliki {$defectCount} temuan "
        . 'kerusakan komponen dengan risiko komplikasi tinggi.';

    $decisionStatus = 'NOT_ECONOMICAL';

} elseif ($economicAvailable) {
    $decisionStatus = $this->economicDecisionStatus(
        $effectiveCostMin,
        $effectiveCostMax,
        $marketValueMin,
        $marketValueMax
    );

    if ($decisionStatus === 'NOT_ECONOMICAL') {
        if ($economicProvisional) {
            $recommendation = 'BERSYARAT';

            $reason = 'Total biaya efektif melebihi estimasi '
                . 'nilai pasar. Verifikasi harga aktual '
                . 'sebelum memutuskan pembelian.';
        } else {
            $recommendation = 'TIDAK LAYAK';

            $reason = 'Bahkan total biaya efektif minimum '
                . 'melebihi batas atas rentang nilai pasar.';
        }

    } elseif ($assessmentResult->classification !== 'layak') {
        $recommendation = 'BERSYARAT';

        $reason = 'Kondisi perangkat memerlukan perhatian; '
            . 'temuan perlu ditangani dan diverifikasi '
            . 'sebelum transaksi.';

    } elseif ($decisionStatus === 'NEGOTIATE_OR_REVIEW') {
        $recommendation = 'BERSYARAT';

        $reason = 'Rentang total biaya efektif dan nilai pasar '
            . 'overlap atau berdekatan; bandingkan kondisi unit '
            . 'dan pertimbangkan negosiasi.';

    } elseif ($decisionStatus === 'POTENTIALLY_WORTHWHILE') {
        $recommendation = 'BERSYARAT';

        $reason = 'Total biaya efektif masih di bawah nilai pasar, '
            . 'tetapi margin penghematan belum cukup '
            . 'untuk rekomendasi kuat.';

    } elseif ($economicProvisional) {
        $recommendation = 'BERSYARAT';

        $reason = 'Kondisi teknis perangkat layak, tetapi '
            . 'referensi harga belum terverifikasi. '
            . 'Bandingkan dengan harga pasar aktual.';

    } elseif ($decisionStatus === 'ATTRACTIVE_AFTER_REPAIR') {
        $recommendation = 'LAYAK';

        $reason = 'Kondisi perangkat layak dan seluruh rentang '
            . 'total biaya efektif berada di bawah '
            . 'rentang nilai pasar.';

    } else {
        $recommendation = 'BERSYARAT';

        $reason = 'Evaluasi pembelian masih memerlukan verifikasi.';
    }

    if (
        $economicProvisional
        && in_array($decisionStatus, [
            'NEGOTIATE_OR_REVIEW',
            'POTENTIALLY_WORTHWHILE',
        ], true)
    ) {
        $reason .= ' Referensi harga belum terverifikasi.';
    }

} else {
    $recommendation = null;

    $reason = $this->missingEconomicReason(
        $missingEconomicData
    );

    if (in_array(
        $assessmentResult->classification,
        ['bersyarat', 'unverified'],
        true
    )) {
        $recommendation = 'BERSYARAT';

        $reason = 'Kondisi perangkat memerlukan perhatian; '
            . 'data ekonomi belum lengkap '
            . 'untuk perbandingan harga.';
    }
}


        return [
            'recommendation' => $recommendation,
            'reason' => $reason,
            'diagnosis' => $assessmentResult->classification,
            'certainty_factor' => $assessmentResult->confidence_score === null
                ? null
                : (float) $assessmentResult->confidence_score,
            'economic_available' => $economicAvailable,
            'effective_cost_min' => $effectiveCostMin,
            'effective_cost_max' => $effectiveCostMax,
            'market_value_min' => $marketValueMin,
            'market_value_max' => $marketValueMax,
            'decision_status' => $decisionStatus,
            'technical_blocker' => $technicalBlocker,
            'market_value_fresh' => $marketValueFresh,
            'market_value_source' => $marketValue?->data_source,
            'market_value_is_ai_estimated' => $isAiEstimated,
            'economic_provisional' => $economicProvisional,
            'market_value_expires_at' => $marketValue?->expires_at?->toIso8601String(),
            'missing_economic_data' => $missingEconomicData,
            'defect_count' => $defectCount,
            'has_compound_defects' => $hasCompoundDefects,
            'overall_grade' => $decisionStatus === 'INSUFFICIENT_TECHNICAL_DATA'
                ? null
                : $this->determineOverallGrade($recommendation, $defectCount, $technicalBlocker),
            'buyer_safety_checklist' => $this->buyerSafetyChecklist(),
            'target_offer_price' => $this->targetOfferPrice($effectiveCost, $marketValue),
        ];
    }

    private function missingEconomicData(array $effectiveCost, ?MarketValue $marketValue): array
    {
        $missing = [];

        if (! $effectiveCost['has_purchase_price']) {
            $missing[] = 'purchase_price';
        }

        if (! $effectiveCost['has_repair_estimate']) {
            $missing[] = 'repair_estimate';
        }

        if ($effectiveCost['effective_cost_min'] === null || $effectiveCost['effective_cost_max'] === null) {
            $missing[] = 'effective_cost';
        }

        if ($marketValue === null || $marketValue->market_price_min === null || $marketValue->market_price_max === null) {
            $missing[] = 'market_value';
        }

       if (
            $marketValue !== null
            && ! $this->isMarketValueFresh($marketValue)
        ) {
            $missing[] = 'market_value_stale';
        }

        return $missing;
    }

    private function missingEconomicReason(array $missingEconomicData): string
    {
        return 'Evaluasi ekonomi belum dapat dilakukan karena data harga belum lengkap.';
    }

    private function economicDecisionStatus(
        ?string $effectiveCostMin,
        ?string $effectiveCostMax,
        ?string $marketValueMin,
        ?string $marketValueMax
    ): string {
        if ($effectiveCostMin === null || $effectiveCostMax === null || $marketValueMin === null || $marketValueMax === null) {
            return 'INSUFFICIENT_ECONOMIC_DATA';
        }

        $effectiveCostMinUnits = $this->minorUnits($effectiveCostMin);
        $effectiveCostMaxUnits = $this->minorUnits($effectiveCostMax);
        $marketValueMinUnits = $this->minorUnits($marketValueMin);
        $marketValueMaxUnits = $this->minorUnits($marketValueMax);

        if ($effectiveCostMinUnits > $marketValueMaxUnits) {
            return 'NOT_ECONOMICAL';
        }

        $targetSavingsMargin = (float) config('purchase_economics.target_savings_margin', 0.05);
        $attractiveThreshold = (int) round($marketValueMinUnits * (1 - $targetSavingsMargin));

        if ($effectiveCostMaxUnits <= $attractiveThreshold) {
            return 'ATTRACTIVE_AFTER_REPAIR';
        }

        if ($effectiveCostMaxUnits <= $marketValueMinUnits) {
            if ($effectiveCostMaxUnits >= $marketValueMinUnits) {
                return 'NEGOTIATE_OR_REVIEW';
            }

            return 'POTENTIALLY_WORTHWHILE';
        }

        return 'NEGOTIATE_OR_REVIEW';
    }

    private function hasTechnicalBlocker(AssessmentResult $assessmentResult): bool
    {
        $factCodes = collect($assessmentResult->contributing_factors ?? [])
            ->pluck('fact_code')
            ->filter(fn ($code) => is_string($code))
            ->all();

        return collect($factCodes)->contains(fn (string $code): bool => in_array($code, config('purchase_economics.hard_blocker_fact_codes', []), true))
            || in_array((string) ($assessmentResult->risk_level ?? ''), config('purchase_economics.high_risk_levels', []), true);
    }

     private function isMarketValueFresh(
            ?MarketValue $marketValue
        ): bool {
            if ($marketValue === null) {
                return false;
            }

            return app(MarketValueService::class)
                ->isUsable($marketValue);
                }

    private function isStaleMarketValue(\DateTimeInterface $observedAt): bool
    {
        $maxAgeDays = (int) config('purchase_economics.market_value_max_age_days', 180);

        return now()->diffInDays($observedAt) > $maxAgeDays;
    }

    private function determineOverallGrade(?string $recommendation, int $defectCount, bool $technicalBlocker): string
    {
        if ($recommendation === 'LAYAK' && $defectCount === 0 && ! $technicalBlocker) {
            return 'GRADE_A';
        }

        if ($recommendation === 'LAYAK' || $recommendation === 'BERSYARAT') {
            return 'GRADE_B';
        }

        return 'GRADE_C';
    }

    /**
     * @return array<int, array{step: string, title: string, description: string}>
     */
    private function buyerSafetyChecklist(): array
    {
        return [
            [
                'step' => '01',
                'title' => 'Wajib Reset Pabrik di Tempat',
                'description' => 'Minta penjual melakukan Factory Reset (Hapus Semua Konten) di depan Anda. Jangan pernah membeli jika penjual menolak atau beralasan lupa sandi akun!',
            ],
            [
                'step' => '02',
                'title' => 'Uji Sinyal dengan 2 Operator',
                'description' => 'Pasang kartu SIM dari operator berbeda (misal Telkomsel & Indosat) untuk memastikan sinyal aktif permanen dan bukan pancingan/IMEI terblokir.',
            ],
            [
                'step' => '03',
                'title' => 'Cek Layar & Sentuhan Penuh',
                'description' => 'Gunakan layar putih polos untuk memeriksa shadow/burn-in & garis. Seret 1 ikon aplikasi ke seluruh sudut layar untuk mendeteksi dead-touch.',
            ],
            [
                'step' => '04',
                'title' => 'Tes Mikrofon, Kamera & Sensor Telepon',
                'description' => 'Rekam video depan & belakang sambil berbicara. Lakukan panggilan telepon untuk memastikan earpiece & sensor jarak (layar mati saat di telinga) bekerja.',
            ],
            [
                'step' => '05',
                'title' => 'Cek Port & Arus Pengisian',
                'description' => 'Colok kabel charger dan goyangkan sedikit perlahan. Pastikan pengisian stabil, tidak putus-nyambung, dan bodi tidak mengalami panas berlebih.',
            ],
        ];
    }

    
private function targetOfferPrice(
    array $effectiveCost,
    ?MarketValue $marketValue
): ?string {
    if (
        $marketValue === null
        || ! $this->isMarketValueFresh($marketValue)
        || $marketValue->market_price_min === null
        || ! ($effectiveCost['has_repair_estimate'] ?? false)
        || ! isset($effectiveCost['repair_cost_max'])
    ) {
        return null;
    }

    $marketMinUnits = $this->minorUnits(
        $marketValue->market_price_min
    );

    $repairMaxUnits = $this->minorUnits(
        (string) $effectiveCost['repair_cost_max']
    );

    $margin = (float) config(
        'purchase_economics.target_savings_margin',
        0.05
    );

    if ($marketValue->isAiGenerated()) {
        $margin += (float) config(
            'purchase_economics.ai_estimation_safety_margin',
            0.10
        );
    }

    $bufferUnits = (int) round(
        $marketMinUnits * $margin
    );

    $safeOfferUnits = max(
        0,
        $marketMinUnits - $repairMaxUnits - $bufferUnits
    );

    return $this->amountFromMinorUnits($safeOfferUnits);
}


    private function amountFromMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    private function minorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}
