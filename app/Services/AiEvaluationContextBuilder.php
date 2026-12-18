<?php

namespace App\Services;

use App\Models\AssessmentResult;
use App\Models\AssessmentSession;
use App\Models\MarketValue;
use App\Models\RepairCost;
use Illuminate\Database\Eloquent\Collection;

class AiEvaluationContextBuilder
{
    /**
     * @param  array<string, mixed>  $purchaseEvaluation
     * @param  array{has_issues: bool, has_unavailable: bool, entries: Collection<int, RepairCost>}  $repairCostEstimates
     * @param  array<string, mixed>  $purchaseRecommendation
     * @return array<string, mixed>
     */
    public function build(
        AssessmentSession $session,
        AssessmentResult $result,
        array $purchaseEvaluation,
        array $repairCostEstimates,
        ?MarketValue $marketValue,
        array $purchaseRecommendation
    ): array {
        $repairs = $repairCostEstimates['entries']
            ->map(fn (RepairCost $repairCost): array => [
                'diagnosis_code' => $repairCost->diagnosis_code,
                'issue' => $repairCost->issue_name,
                'description' => $repairCost->description,
                'minimum_cost' => $repairCost->minimum_cost,
                'maximum_cost' => $repairCost->maximum_cost,
            ])
            ->all();

        return [
            'device' => array_filter([
                'manufacturer' => $session->device?->manufacturer_name,
                'model' => $session->device?->name
                    ?? data_get($session->device_details, 'label'),
                'device_type' => $session->deviceType?->name,
                'storage_variant' => $session->storage_variant,
            ], fn (mixed $value): bool => $value !== null && $value !== ''),
            'technical_assessment' => [
                'classification' => $result->classification,
                'risk_level' => $result->risk_level,
                'confidence_score' => $result->confidence_score,
                'combined_support_score' => $result->combined_support_score,
                'data_completeness' => $result->data_completeness,
                'threshold_met' => $result->threshold_met,
                'triggered_rules' => collect($result->active_rules ?? [])
                    ->map(fn (array $rule): array => array_filter([
                        'code' => $rule['code'] ?? null,
                        'name' => $rule['name'] ?? null,
                        'description' => $rule['description'] ?? null,
                        'conclusion' => $rule['conclusion'] ?? null,
                        'risk_level' => $rule['risk_level'] ?? null,
                        'certainty_factor' => $rule['certainty_factor'] ?? null,
                    ], fn (mixed $value): bool => $value !== null && $value !== ''))
                    ->values()
                    ->all(),
                'findings' => collect($result->contributing_factors ?? [])
                    ->map(fn (array $factor): array => array_filter([
                        'fact_code' => $factor['fact_code'] ?? null,
                        'finding' => $factor['fact'] ?? null,
                        'answer' => $factor['answer'] ?? null,
                        'certainty_factor' => $factor['certainty_factor'] ?? null,
                        'evidence_source' => $factor['source'] ?? null,
                    ], fn (mixed $value): bool => $value !== null && $value !== ''))
                    ->values()
                    ->all(),
                'unknown_or_untested_checks' => collect($result->unverified_data ?? [])
                    ->map(fn (array $item): array => array_filter([
                        'check' => $item['question'] ?? null,
                        'status' => $item['reason'] ?? null,
                    ], fn (mixed $value): bool => $value !== null && $value !== ''))
                    ->values()
                    ->all(),
                'rules_not_evaluable' => collect($result->not_evaluable_rules ?? [])
                    ->map(fn (array $rule): array => array_filter([
                        'code' => $rule['code'] ?? null,
                        'reason' => $rule['reason'] ?? null,
                        'missing_facts' => $rule['missing_facts'] ?? null,
                    ], fn (mixed $value): bool => $value !== null && $value !== ''))
                    ->values()
                    ->all(),
            ],
            'economics' => [
                'asking_price' => $purchaseEvaluation['purchase_price'],
                'repair_estimate_status' => $purchaseEvaluation['repair_estimate_status'],
                'repair_cost_range' => [
                    'minimum' => $purchaseEvaluation['repair_cost_min'],
                    'maximum' => $purchaseEvaluation['repair_cost_max'],
                    'estimates' => $repairs,
                ],
                'effective_cost_range' => [
                    'minimum' => $purchaseEvaluation['effective_cost_min'],
                    'maximum' => $purchaseEvaluation['effective_cost_max'],
                ],
                'market_value' => $marketValue === null ? null : array_filter([
                    'minimum' => $marketValue->market_price_min,
                    'maximum' => $marketValue->market_price_max,
                    'source' => $marketValue->source,
                    'data_source' => $marketValue->data_source,
                    'valuation_method' => $marketValue->valuation_method,
                    'is_ai_estimated' => $marketValue->isAiGenerated(),
                    'expires_at' => $marketValue->expires_at?->toDateString(),
                    'observed_at' => $marketValue->observed_at?->toDateString(),
                    'storage_variant' => $marketValue->storage_variant,
                    'condition' => $marketValue->condition,
                ], fn (mixed $value): bool => $value !== null && $value !== ''),
                'decision_status' => $purchaseRecommendation['decision_status'],
                'economic_data_missing' => $purchaseRecommendation['missing_economic_data'],
                'economic_available' => $purchaseRecommendation['economic_available'],
                'economic_provisional' =>
                $purchaseRecommendation['economic_provisional'] ?? false,
            ],
            'deterministic_recommendation' => [
                'label' => $purchaseRecommendation['recommendation'],
                'reason' => $purchaseRecommendation['reason'],
                'technical_blocker' => $purchaseRecommendation['technical_blocker'],
                'market_value_fresh' => $purchaseRecommendation['market_value_fresh'],
            ],
        ];
    }
}
