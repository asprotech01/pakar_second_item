<?php

namespace Tests\Feature\Services;

use App\Models\AssessmentResult;
use App\Models\AssessmentSession;
use App\Models\Device;
use App\Models\DeviceType;
use App\Models\MarketValue;
use App\Models\RepairCost;
use App\Services\AiEvaluationContextBuilder;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AiEvaluationContextBuilderTest extends TestCase
{
    #[Test]
    public function context_uses_existing_assessment_values_and_excludes_private_notes_and_identifiers(): void
    {
        $session = new AssessmentSession([
            'user_id' => 28,
            'storage_variant' => '128GB',
            'purchase_price' => '2500000.00',
            'device_details' => ['label' => 'iPhone 15'],
        ]);
        $session->setAttribute('id', 91);
        $session->setRelation('device', new Device([
            'name' => 'iPhone 15',
            'manufacturer_name' => 'Apple',
        ]));
        $session->setRelation('deviceType', new DeviceType(['name' => 'Smartphone iOS']));

        $result = new AssessmentResult([
            'classification' => 'unverified',
            'confidence_score' => 0,
            'combined_support_score' => null,
            'data_completeness' => 80,
            'risk_level' => 'unknown',
            'threshold_met' => false,
            'active_rules' => [],
            'contributing_factors' => [[
                'fact_code' => 'activation_lock_issue',
                'fact' => 'Activation lock issue',
                'answer' => 'Unknown',
                'certainty_factor' => 0,
                'source' => 'DIRECT_INSPECTION',
                'notes' => 'private inspection note',
            ]],
            'unverified_data' => [[
                'question' => 'Activation lock',
                'reason' => 'not_tested',
                'state' => 'NOT_TESTED',
                'source' => 'UNKNOWN',
            ]],
            'not_evaluable_rules' => [],
        ]);
        $repairCostEstimates = [
            'has_issues' => false,
            'has_unavailable' => false,
            'entries' => new Collection([
                new RepairCost([
                    'diagnosis_code' => 'display_issue',
                    'issue_name' => 'Display',
                    'description' => 'Replace damaged display',
                    'minimum_cost' => '100000.00',
                    'maximum_cost' => '200000.00',
                ]),
            ]),
        ];
        $marketValue = new MarketValue([
            'market_price_min' => '3000000.00',
            'market_price_max' => '3500000.00',
            'source' => 'Local sample',
            'observed_at' => '2026-10-10',
            'storage_variant' => '128GB',
            'condition' => 'used',
        ]);

        $context = app(AiEvaluationContextBuilder::class)->build(
            $session,
            $result,
            [
                'purchase_price' => '2500000.00',
                'repair_estimate_status' => 'available',
                'repair_cost_min' => '100000.00',
                'repair_cost_max' => '200000.00',
                'effective_cost_min' => '2600000.00',
                'effective_cost_max' => '2700000.00',
            ],
            $repairCostEstimates,
            $marketValue,
            [
                'recommendation' => 'BERSYARAT',
                'reason' => 'Complete the missing checks before purchase.',
                'decision_status' => 'NEGOTIATE_OR_REVIEW',
                'missing_economic_data' => [],
                'economic_available' => true,
                'technical_blocker' => true,
                'market_value_fresh' => true,
            ]
        );
        $serializedContext = json_encode($context, JSON_THROW_ON_ERROR);

        $this->assertSame('unverified', $context['technical_assessment']['classification']);
        $this->assertSame(
            'not_tested',
            $context['technical_assessment']['unknown_or_untested_checks'][0]['status']
        );
        $this->assertSame(
            'activation_lock_issue',
            $context['technical_assessment']['findings'][0]['fact_code']
        );
        $this->assertSame('3000000.00', $context['economics']['market_value']['minimum']);
        $this->assertSame('BERSYARAT', $context['deterministic_recommendation']['label']);
        $this->assertStringNotContainsString('private inspection note', $serializedContext);
        $this->assertStringNotContainsString('"user_id"', $serializedContext);
        $this->assertStringNotContainsString('"id":91', $serializedContext);
    }
}
