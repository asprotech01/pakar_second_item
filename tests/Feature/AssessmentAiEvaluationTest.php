<?php

namespace Tests\Feature;

use App\Models\AssessmentSession;
use App\Models\Device;
use App\Models\DeviceType;
use App\Models\MarketValue;
use App\Models\User;
use Database\Seeders\ExpertSystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AssessmentAiEvaluationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function result_page_does_not_request_ai_until_user_submits_and_then_shows_cached_analysis(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($user);
        $this->seed(ExpertSystemSeeder::class);
        $session = $this->createEvaluatedSession($user);
        $this->configureOpenRouter();
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => ['content' => json_encode($this->validAnalysis(), JSON_THROW_ON_ERROR)],
                ]],
            ]),
        ]);

        $resultUrl = route('assessments.result', $session);
        $this->get($resultUrl)
            ->assertOk()
            ->assertSee('Layak dipertimbangkan')
            ->assertSee('Evaluasi Pembelian')
            ->assertSee('LAYAK')
            ->assertSee('Analisis AI OpenRouter')
            ->assertSee('Minta analisis AI')
            ->assertDontSee('Berpotensi layak');
        Http::assertNothingSent();

        $this->post(route('assessments.ai-analysis', $session))
            ->assertRedirect($resultUrl);
        $analysisResponse = $this->get($resultUrl);

        $analysisResponse->assertOk()
            ->assertSee('Berpotensi layak')
            ->assertSee('Sejalan dengan hasil sistem')
            ->assertSee('Analisis AI selesai.')
            ->assertDontSee('test-api-key');
        Http::assertSentCount(1);

        $this->get($resultUrl)
            ->assertOk()
            ->assertSee('Minta analisis AI')
            ->assertDontSee('Berpotensi layak');
        Http::assertSentCount(1);

        $this->post(route('assessments.ai-analysis', $session))
            ->assertRedirect($resultUrl);
        $this->get($resultUrl)
            ->assertOk()
            ->assertSee('Berpotensi layak');
        Http::assertSentCount(1);

        $this->assertSame('layak', $session->result()->firstOrFail()->classification);
        $this->assertSame(90.0, $session->result()->firstOrFail()->confidence_score);
    }

    #[Test]
    public function provider_failure_does_not_prevent_existing_deterministic_result_from_rendering(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($user);
        $this->seed(ExpertSystemSeeder::class);
        $session = $this->createEvaluatedSession($user);
        $this->configureOpenRouter();
        Http::preventStrayRequests();
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response(['error' => 'unavailable'], 503),
        ]);

        $resultUrl = route('assessments.result', $session);
        $this->get($resultUrl)
            ->assertOk()
            ->assertSee('Minta analisis AI');
        Http::assertNothingSent();

        $this->post(route('assessments.ai-analysis', $session))
            ->assertRedirect($resultUrl);
        $this->get($resultUrl)->assertOk()
            ->assertSee('Layak dipertimbangkan')
            ->assertSee('Evaluasi Pembelian')
            ->assertSee('Analisis AI belum tersedia. Periksa keterangannya di bawah dan coba lagi.')
            ->assertSee('OpenRouter tidak dapat menyelesaikan analisis saat ini.');
        $this->assertSame('layak', $session->result()->firstOrFail()->classification);
    }

    #[Test]
    public function unauthorized_user_cannot_trigger_ai_analysis_for_another_users_assessment(): void
    {
        $owner = User::factory()->create();
        $this->seed(ExpertSystemSeeder::class);
        $session = $this->createEvaluatedSession($owner);
        $this->actingAs(User::factory()->create());
        $this->configureOpenRouter();
        Http::preventStrayRequests();

        $this->post(route('assessments.ai-analysis', $session))->assertForbidden();

        Http::assertNothingSent();
    }

    #[Test]
    public function result_page_can_request_ai_using_gemini_provider(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($user);
        $this->seed(ExpertSystemSeeder::class);
        $session = $this->createEvaluatedSession($user);
        $this->configureGemini();
        Http::preventStrayRequests();
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash:generateContent*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [
                            ['text' => json_encode($this->validAnalysis(), JSON_THROW_ON_ERROR)],
                        ],
                        'role' => 'model',
                    ],
                    'finishReason' => 'STOP',
                ]],
            ]),
        ]);

        $resultUrl = route('assessments.result', $session);
        $this->get($resultUrl)
            ->assertOk()
            ->assertSee('Analisis AI Google Gemini')
            ->assertSee('Minta analisis AI');
        Http::assertNothingSent();

        $this->post(route('assessments.ai-analysis', $session))
            ->assertRedirect($resultUrl);

        $this->get($resultUrl)
            ->assertOk()
            ->assertSee('Berpotensi layak')
            ->assertSee('Sejalan dengan hasil sistem')
            ->assertDontSee('gemini-secret-key');
        Http::assertSentCount(1);
    }

    private function configureGemini(): void
    {
        config()->set('services.ai.provider', 'gemini');
        config()->set('services.gemini.api_key', 'gemini-secret-key');
        config()->set('services.gemini.model', 'gemini-3.5-flash');
        config()->set('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta');
        config()->set('services.gemini.connect_timeout', 3);
        config()->set('services.gemini.timeout', 20);
    }

    private function createEvaluatedSession(User $user): AssessmentSession
    {
        $device = Device::query()->create([
            'mobile_api_id' => 'ai-test-phone-'.$user->id,
            'name' => 'iPhone 15',
            'manufacturer_name' => 'Apple',
            'storage' => ['128GB'],
        ]);
        $deviceType = DeviceType::query()->where('slug', 'iphone')->firstOrFail();
        $session = AssessmentSession::query()->create([
            'user_id' => $user->id,
            'device_type_id' => $deviceType->id,
            'device_id' => $device->id,
            'storage_variant' => '128GB',
            'purchase_price' => '2500000.00',
            'status' => 'evaluated',
            'device_details' => ['label' => 'iPhone 15'],
        ]);
        $session->result()->create([
            'classification' => 'layak',
            'confidence_score' => 90,
            'combined_support_score' => 90,
            'data_completeness' => 100,
            'risk_level' => 'low',
            'threshold_met' => true,
            'confidence_threshold' => 0.6,
            'completeness_threshold' => 0.7,
            'active_rules' => [[
                'code' => 'all_checks_ok',
                'name' => 'All checks are normal',
                'description' => 'No issues were found.',
                'conclusion' => 'device_usable',
                'certainty_factor' => 0.9,
                'risk_level' => 'low',
                'experts' => [],
            ]],
            'contributing_factors' => [],
            'unverified_data' => [],
            'not_evaluable_rules' => [],
            'recommendations' => [],
            'evaluated_at' => now(),
        ]);
        MarketValue::query()->create([
            'device_id' => $device->id,
            'storage_variant' => '128GB',
            'market_price_min' => '3000000.00',
            'market_price_max' => '3500000.00',
            'source' => 'Test market source',
            'observed_at' => now(),
        ]);

        return $session;
    }

    private function configureOpenRouter(): void
    {
        config()->set('services.ai.provider', 'openrouter');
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
            'summary' => 'The recorded evidence supports a potentially worthwhile purchase.',
            'supporting_factors' => ['The stored technical result is favorable.'],
            'concerns' => [],
            'missing_information' => [],
            'technical_analysis' => 'The stored inspection findings support the deterministic classification.',
            'economic_analysis' => 'The supplied repair and market comparisons are favorable.',
            'recommended_actions' => ['Verify device functions and ownership documents in person.'],
            'consistency_status' => 'AGREES',
            'limitations' => ['This is a second opinion and not a guarantee.'],
        ];
    }
}
