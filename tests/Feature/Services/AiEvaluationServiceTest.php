<?php

namespace Tests\Feature\Services;

use App\Models\AssessmentResult;
use App\Models\AssessmentSession;
use App\Models\Device;
use App\Models\DeviceType;
use App\Models\MarketValue;
use App\Models\RepairCost;
use App\Services\AiEvaluationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AiEvaluationServiceTest extends TestCase
{
    #[Test]
    public function valid_json_is_validated_and_cached_for_an_unchanged_assessment(): void
    {
        $this->configureOpenRouter();
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => ['content' => json_encode($this->validAnalysis(), JSON_THROW_ON_ERROR)],
                ]],
            ]),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();

        $service = app(AiEvaluationService::class);
        $firstAnalysis = $service->analyze($session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation);
        $cachedAnalysis = $service->analyze($session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation);

        $this->assertSame('available', $firstAnalysis['status']);
        $this->assertSame('AGREES', $firstAnalysis['analysis']['consistency_status']);
        $this->assertSame('openrouter/free', $firstAnalysis['model']);
        $this->assertTrue($cachedAnalysis['cached']);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization')
            && $request->url() === 'https://openrouter.ai/api/v1/chat/completions'
            && $request->data()['model'] === 'openrouter/free');
    }

    #[Test]
    public function request_contains_only_sanitized_assessment_context(): void
    {
        $this->configureOpenRouter();
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => ['content' => json_encode($this->validAnalysis(), JSON_THROW_ON_ERROR)],
                ]],
            ]),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();

        app(AiEvaluationService::class)->analyze(
            $session,
            $result,
            $purchaseEvaluation,
            $repairs,
            $marketValue,
            $recommendation
        );

        Http::assertSent(function (Request $request): bool {
            $context = json_decode($request->data()['messages'][1]['content'], true);

            return $context['device']['model'] === 'iPhone 15'
                && $context['technical_assessment']['classification'] === 'layak'
                && $context['economics']['asking_price'] === '2500000.00'
                && ! array_key_exists('user_id', $context)
                && ! str_contains($request->data()['messages'][1]['content'], 'inspection note');
        });
    }

    #[Test]
    public function malformed_json_is_reported_as_unavailable(): void
    {
        $this->configureOpenRouter();
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => '{not json']]],
            ]),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();

        $analysis = app(AiEvaluationService::class)->analyze(
            $session,
            $result,
            $purchaseEvaluation,
            $repairs,
            $marketValue,
            $recommendation
        );

        $this->assertSame('unavailable', $analysis['status']);
        $this->assertSame('invalid_format', $analysis['reason']);
        $this->assertNull($analysis['analysis']);
    }

    #[Test]
    public function empty_response_content_is_reported_as_unavailable(): void
    {
        $this->configureOpenRouter();
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => '']]],
            ]),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();

        $analysis = app(AiEvaluationService::class)->analyze(
            $session,
            $result,
            $purchaseEvaluation,
            $repairs,
            $marketValue,
            $recommendation
        );

        $this->assertSame('unavailable', $analysis['status']);
        $this->assertSame('invalid_format', $analysis['reason']);
    }

    #[Test]
    #[DataProvider('invalidAnalysisResponses')]
    public function incomplete_or_unknown_response_values_are_rejected(
        array $responseContent,
        string $expectedReason
    ): void {
        $this->configureOpenRouter();
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => json_encode($responseContent, JSON_THROW_ON_ERROR)]]],
            ]),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();

        $analysis = app(AiEvaluationService::class)->analyze(
            $session,
            $result,
            $purchaseEvaluation,
            $repairs,
            $marketValue,
            $recommendation
        );

        $this->assertSame('unavailable', $analysis['status']);
        $this->assertSame($expectedReason, $analysis['reason']);
    }

    #[Test]
    public function unsupported_numeric_claims_are_rejected(): void
    {
        $this->configureOpenRouter();
        $responseContent = $this->validAnalysis();
        $responseContent['summary'] = 'The device will last for 5 years.';
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => json_encode($responseContent, JSON_THROW_ON_ERROR)]]],
            ]),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();

        $analysis = app(AiEvaluationService::class)->analyze(
            $session,
            $result,
            $purchaseEvaluation,
            $repairs,
            $marketValue,
            $recommendation
        );

        $this->assertSame('unavailable', $analysis['status']);
        $this->assertSame('unsupported_numeric_claim', $analysis['reason']);
    }

    #[Test]
    public function unsupported_safety_claims_are_rejected(): void
    {
        $this->configureOpenRouter();
        $responseContent = $this->validAnalysis();
        $responseContent['summary'] = 'The device is safe to purchase.';
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => json_encode($responseContent, JSON_THROW_ON_ERROR)]]],
            ]),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();

        $analysis = app(AiEvaluationService::class)->analyze(
            $session,
            $result,
            $purchaseEvaluation,
            $repairs,
            $marketValue,
            $recommendation
        );

        $this->assertSame('unavailable', $analysis['status']);
        $this->assertSame('unsupported_claim', $analysis['reason']);
    }

    #[Test]
    public function known_device_model_numbers_and_json_code_fences_are_accepted(): void
    {
        $this->configureOpenRouter();
        $responseContent = $this->validAnalysis();
        $responseContent['summary'] = 'The iPhone 15 result is supported by the recorded checks.';
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => "```json\n".json_encode($responseContent, JSON_THROW_ON_ERROR)."\n```",
                    ],
                ]],
            ]),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();

        $analysis = app(AiEvaluationService::class)->analyze(
            $session,
            $result,
            $purchaseEvaluation,
            $repairs,
            $marketValue,
            $recommendation
        );

        $this->assertSame('available', $analysis['status']);
        $this->assertSame(
            'The iPhone 15 result is supported by the recorded checks.',
            $analysis['analysis']['summary']
        );
    }

    #[Test]
    public function critical_blockers_force_review_despite_a_positive_ai_assessment(): void
    {
        $this->configureOpenRouter();
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => json_encode($this->validAnalysis(), JSON_THROW_ON_ERROR)]]],
            ]),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();
        $recommendation['technical_blocker'] = true;

        $analysis = app(AiEvaluationService::class)->analyze(
            $session,
            $result,
            $purchaseEvaluation,
            $repairs,
            $marketValue,
            $recommendation
        );

        $this->assertSame('POTENTIALLY_WORTHWHILE', $analysis['analysis']['overall_assessment']);
        $this->assertSame('REVIEW_REQUIRED', $analysis['analysis']['consistency_status']);
    }

    #[Test]
    public function untested_checks_force_review_and_cannot_be_reported_as_normal(): void
    {
        $this->configureOpenRouter();
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => json_encode($this->validAnalysis(), JSON_THROW_ON_ERROR)]]],
            ]),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();
        $result->unverified_data = [[
            'question' => 'Activation lock',
            'reason' => 'not_tested',
            'state' => 'NOT_TESTED',
        ]];

        $analysis = app(AiEvaluationService::class)->analyze(
            $session,
            $result,
            $purchaseEvaluation,
            $repairs,
            $marketValue,
            $recommendation
        );

        $this->assertSame('REVIEW_REQUIRED', $analysis['analysis']['consistency_status']);
    }

    #[Test]
    public function conflicting_ai_assessment_is_marked_as_disagreement(): void
    {
        $this->configureOpenRouter();
        $responseContent = $this->validAnalysis();
        $responseContent['overall_assessment'] = 'NOT_ECONOMICALLY_ATTRACTIVE';
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => json_encode($responseContent, JSON_THROW_ON_ERROR)]]],
            ]),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();

        $analysis = app(AiEvaluationService::class)->analyze(
            $session,
            $result,
            $purchaseEvaluation,
            $repairs,
            $marketValue,
            $recommendation
        );

        $this->assertSame('DISAGREES', $analysis['analysis']['consistency_status']);
    }

    #[Test]
    public function rate_limit_and_connection_errors_are_graceful_and_rate_limits_are_cached_briefly(): void
    {
        $this->configureOpenRouter();
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response(['error' => 'limited'], 429),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();
        $service = app(AiEvaluationService::class);
        $rateLimited = $service->analyze($session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation);
        $cachedRateLimit = $service->analyze($session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation);

        $this->assertSame('rate_limited', $rateLimited['reason']);
        $this->assertTrue($cachedRateLimit['cached']);
        Http::assertSentCount(1);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::failedConnection(),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();
        $result->risk_level = 'medium';
        $networkError = $service->analyze($session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation);

        $this->assertSame('network_error', $networkError['reason']);

    }

    #[Test]
    public function timeout_is_distinguished_from_a_network_connection_failure(): void
    {
        $this->configureOpenRouter();
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => fn (Request $request) => throw new ConnectionException('Timed out'),
        ]);
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();

        $timeout = app(AiEvaluationService::class)->analyze(
            $session,
            $result,
            $purchaseEvaluation,
            $repairs,
            $marketValue,
            $recommendation
        );

        $this->assertSame('timeout', $timeout['reason']);
    }

    #[Test]
    public function missing_credentials_do_not_send_a_request(): void
    {
        config()->set('services.openrouter.api_key', '');
        Http::preventStrayRequests();
        [$session, $result, $purchaseEvaluation, $repairs, $marketValue, $recommendation] = $this->analysisInputs();

        $analysis = app(AiEvaluationService::class)->analyze(
            $session,
            $result,
            $purchaseEvaluation,
            $repairs,
            $marketValue,
            $recommendation
        );

        $this->assertSame('not_configured', $analysis['reason']);
        Http::assertNothingSent();
    }

    public static function invalidAnalysisResponses(): array
    {
        $validResponse = [
            'overall_assessment' => 'POTENTIALLY_WORTHWHILE',
            'summary' => 'Evidence is consistent with the system result.',
            'supporting_factors' => ['The inspected findings support the conclusion.'],
            'concerns' => [],
            'missing_information' => [],
            'technical_analysis' => 'The recorded checks support the technical result.',
            'economic_analysis' => 'The supplied economic comparison appears favorable.',
            'recommended_actions' => ['Verify the device in person before paying.'],
            'consistency_status' => 'AGREES',
            'limitations' => ['This is a second opinion, not a guarantee.'],
        ];
        $missingRequiredField = $validResponse;
        unset($missingRequiredField['summary']);
        $unknownCategory = $validResponse;
        $unknownCategory['overall_assessment'] = 'GUARANTEED_PURCHASE';
        $unknownFactReference = $validResponse;
        $unknownFactReference['summary'] = 'The model inferred imei_verified.';

        return [
            'required field missing' => [$missingRequiredField, 'invalid_schema'],
            'unknown category' => [$unknownCategory, 'invalid_schema'],
            'unknown fact reference' => [$unknownFactReference, 'unsupported_reference'],
        ];
    }

    private function configureOpenRouter(): void
    {
        config()->set('services.openrouter.api_key', 'test-api-key');
        config()->set('services.openrouter.model', 'openrouter/free');
        config()->set('services.openrouter.base_url', 'https://openrouter.ai/api/v1');
        config()->set('services.openrouter.connect_timeout', 3);
        config()->set('services.openrouter.timeout', 15);
    }

    private function validAnalysis(): array
    {
        return [
            'overall_assessment' => 'POTENTIALLY_WORTHWHILE',
            'summary' => 'The recorded evidence is consistent with the deterministic result.',
            'supporting_factors' => ['The inspected condition supports the recorded classification.'],
            'concerns' => [],
            'missing_information' => [],
            'technical_analysis' => 'The known inspection findings support the recorded technical classification.',
            'economic_analysis' => 'The supplied cost and market ranges indicate a potentially favorable comparison.',
            'recommended_actions' => ['Verify all listed checks in person before paying.'],
            'consistency_status' => 'AGREES',
            'limitations' => ['This is a second opinion, not a purchase-success probability.'],
        ];
    }

    private function analysisInputs(): array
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
            'classification' => 'layak',
            'confidence_score' => 90,
            'combined_support_score' => 90,
            'data_completeness' => 100,
            'risk_level' => 'low',
            'threshold_met' => true,
            'active_rules' => [[
                'code' => 'all_checks_ok',
                'name' => 'All checks are normal',
                'description' => 'No issues were found.',
                'conclusion' => 'phone_usable',
                'certainty_factor' => 0.9,
                'risk_level' => 'low',
            ]],
            'contributing_factors' => [[
                'fact_code' => 'battery_normal',
                'fact' => 'Battery normal',
                'answer' => 'Normal',
                'certainty_factor' => 1,
                'source' => 'DIRECT_INSPECTION',
                'notes' => 'inspection note must not leave the server',
            ]],
            'unverified_data' => [],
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
        $purchaseEvaluation = [
            'purchase_price' => '2500000.00',
            'repair_estimate_status' => 'available',
            'repair_cost_min' => '100000.00',
            'repair_cost_max' => '200000.00',
            'effective_cost_min' => '2600000.00',
            'effective_cost_max' => '2700000.00',
        ];
        $marketValue = new MarketValue([
            'market_price_min' => '3000000.00',
            'market_price_max' => '3500000.00',
            'source' => 'Local sample',
            'observed_at' => '2026-10-10',
            'storage_variant' => '128GB',
            'condition' => 'used',
        ]);
        $purchaseRecommendation = [
            'recommendation' => 'LAYAK',
            'reason' => 'The total effective cost is below the available market range.',
            'decision_status' => 'ATTRACTIVE_AFTER_REPAIR',
            'missing_economic_data' => [],
            'economic_available' => true,
            'technical_blocker' => false,
            'market_value_fresh' => true,
        ];

        return [
            $session,
            $result,
            $purchaseEvaluation,
            $repairCostEstimates,
            $marketValue,
            $purchaseRecommendation,
        ];
    }
}
