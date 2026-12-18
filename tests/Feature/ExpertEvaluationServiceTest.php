<?php

namespace Tests\Feature;

use App\Models\AssessmentAnswer;
use App\Models\AssessmentSession;
use App\Models\DeviceType;
use App\Models\Question;
use App\Models\Rule;
use App\Models\User;
use App\Services\ExpertSystem\ExpertEvaluationService;
use Database\Seeders\ExpertSystemSeeder;
use Database\Seeders\RepairCostSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExpertEvaluationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ExpertSystemSeeder::class);
    }

    #[Test]
    public function home_page_displays_the_assessment_dashboard_instead_of_the_laravel_welcome_screen(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Keputusan baik')
            ->assertSee('Smartphone Android')
            ->assertSee('Pilih perangkat')
            ->assertSee('iPhone');
    }

    #[Test]
    public function dashboard_uses_one_shared_device_search_and_profile_form_for_all_platforms(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('name="device_id"', false)
            ->assertSee('name="device_type_id"', false)
            ->assertSee('Cari nama atau merek')
            ->assertSee('Smartphone Android')
            ->assertSee('iPhone')
            ->assertDontSee('name="device_label"', false);
    }

    #[Test]
    public function browser_assessment_flow_saves_answers_and_displays_explainable_result(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $deviceType = DeviceType::where('slug', 'android-smartphone')->firstOrFail();

        $this->post(route('assessments.store'), [
            'device_type_id' => $deviceType->id,
            'device_label' => 'Galaxy A54',
        ])->assertRedirect();

        $session = AssessmentSession::latest()->firstOrFail();
        $this->get(route('assessments.show', $session))
            ->assertOk()
            ->assertSee('Belum diketahui')
            ->assertSee('Sumber bukti');

        $answers = [];
        foreach (Question::with('options')->get() as $question) {
            $option = $question->options->firstWhere('code', 'normal');
            $answers[$question->id] = [
                'selection' => 'option:'.$option->id,
                'source' => 'DIRECT_INSPECTION',
            ];
        }

        $this->post(route('assessments.evaluate', $session), ['answers' => $answers])
            ->assertRedirect(route('assessments.result', $session));

        $this->get(route('assessments.result', $session))
            ->assertOk()
            ->assertSee('Galaxy A54')
            ->assertSee('Layak dipertimbangkan')
            ->assertSee('Evaluasi Pembelian')
            ->assertSee('Evaluasi ekonomi belum dapat dilakukan karena data harga belum lengkap.')
            ->assertSee('DATA COMPLETENESS')
            ->assertSee('all_required_checks_normal');
    }

    #[Test]
    public function unknown_answer_lowers_completeness_and_never_triggers_the_all_clear_rule(): void
    {
        $session = $this->makeSession();
        $unknownQuestion = Question::where('code', 'activation_lock')->firstOrFail();

        foreach (Question::all() as $question) {
            if ($question->is($unknownQuestion)) {
                $session->answers()->create([
                    'question_id' => $question->id,
                    'answer_state' => AssessmentAnswer::STATE_UNKNOWN,
                    'evidence_source' => 'UNKNOWN',
                ]);

                continue;
            }

            $option = $question->options()->where('code', 'normal')->firstOrFail();
            $session->answers()->create([
                'question_id' => $question->id,
                'question_option_id' => $option->id,
                'answer_state' => AssessmentAnswer::STATE_KNOWN,
                'evidence_source' => 'DIRECT_INSPECTION',
            ]);
        }

        $result = app(ExpertEvaluationService::class)->evaluate($session);

        $this->assertSame(91.67, $result->data_completeness);
        $this->assertSame('unverified', $result->classification);
        $this->assertFalse($result->threshold_met);
        $this->assertSame('UNKNOWN', $result->unverified_data[0]['state']);
        $this->assertSame([], $result->active_rules);
    }

    #[Test]
    public function complete_normal_evidence_produces_an_explainable_viable_result(): void
    {
        $session = $this->makeSession();

        foreach (Question::all() as $question) {
            $option = $question->options()->where('code', 'normal')->firstOrFail();
            $session->answers()->create([
                'question_id' => $question->id,
                'question_option_id' => $option->id,
                'answer_state' => AssessmentAnswer::STATE_KNOWN,
                'evidence_source' => 'DIRECT_INSPECTION',
            ]);
        }

        $result = app(ExpertEvaluationService::class)->evaluate($session);

        $this->assertSame('layak', $result->classification);
        $this->assertSame(90.0, $result->confidence_score);
        $this->assertSame(100.0, $result->data_completeness);
        $this->assertSame('low', $result->risk_level);
        $this->assertTrue($result->threshold_met);
        $this->assertSame('all_required_checks_normal', $result->active_rules[0]['code']);
    }

    #[Test]
    public function many_moderate_findings_do_not_saturate_diagnosis_confidence(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $session = $this->makeSession();
        $issueCodes = [
            'physical_condition',
            'display_condition',
            'battery_health',
            'charging_condition',
            'camera_condition',
            'audio_condition',
            'biometric_condition',
            'network_condition',
            'button_condition',
        ];

        foreach (Question::with('options')->get() as $question) {
            $optionCode = in_array($question->code, $issueCodes, true) ? 'issue' : 'normal';
            $option = $question->options->firstWhere('code', $optionCode);
            $session->answers()->create([
                'question_id' => $question->id,
                'question_option_id' => $option->id,
                'answer_state' => AssessmentAnswer::STATE_KNOWN,
                'evidence_source' => 'DIRECT_INSPECTION',
            ]);
        }

        $result = app(ExpertEvaluationService::class)->evaluate($session);

        $this->assertSame('bersyarat', $result->classification);
        $this->assertSame(85.0, $result->confidence_score);
        $this->assertSame(100.0, $result->combined_support_score);
        $this->assertSame(0.6, $result->confidence_threshold);
        $this->get(route('assessments.result', $session))
            ->assertOk()
            ->assertSee('Confidence diagnosis memakai CF dari rule terkuat')
            ->assertSee('Dukungan gabungan rule untuk diagnosis ini: 100.00% (CF gabungan, bukan probabilitas).')
            ->assertSee('Ambang minimum kelulusan (pengaturan tipe perangkat): 60%.')
            ->assertSee('Nilai ini batas pembanding, bukan hasil perhitungan.');
    }

    #[Test]
    public function strongest_critical_rule_selects_its_diagnosis_over_many_moderate_findings(): void
    {
        $session = $this->makeSession();
        $issueCodes = [
            'physical_condition',
            'display_condition',
            'battery_health',
            'battery_swelling',
            'charging_condition',
            'camera_condition',
            'audio_condition',
            'biometric_condition',
            'network_condition',
            'button_condition',
        ];

        foreach (Question::with('options')->get() as $question) {
            $optionCode = in_array($question->code, $issueCodes, true) ? 'issue' : 'normal';
            $option = $question->options->firstWhere('code', $optionCode);
            $session->answers()->create([
                'question_id' => $question->id,
                'question_option_id' => $option->id,
                'answer_state' => AssessmentAnswer::STATE_KNOWN,
                'evidence_source' => 'DIRECT_INSPECTION',
            ]);
        }

        $result = app(ExpertEvaluationService::class)->evaluate($session);

        $this->assertSame('tidak_direkomendasikan', $result->classification);
        $this->assertSame(99.0, $result->confidence_score);
        $this->assertSame(99.0, $result->combined_support_score);
        $this->assertSame('critical', $result->risk_level);
    }

    #[Test]
    public function result_page_lists_repair_estimates_for_detected_issues(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $this->seed(RepairCostSeeder::class);
        $session = $this->makeSession();
        $batteryQuestion = Question::where('code', 'battery_health')->firstOrFail();

        foreach (Question::all() as $question) {
            $option = $question->options()->where('code', $question->is($batteryQuestion) ? 'issue' : 'normal')->firstOrFail();
            $session->answers()->create([
                'question_id' => $question->id,
                'question_option_id' => $option->id,
                'answer_state' => AssessmentAnswer::STATE_KNOWN,
                'evidence_source' => 'DIRECT_INSPECTION',
            ]);
        }

        app(ExpertEvaluationService::class)->evaluate($session);

        $this->get(route('assessments.result', $session))
            ->assertOk()
            ->assertSee('Estimasi perbaikan')
            ->assertSee('Baterai')
            ->assertSee('Rp350.000 – Rp700.000');
    }

    #[Test]
    public function unknown_evidence_source_is_unverified_and_never_contributes_a_fact(): void
    {
        $session = $this->makeSession();
        $unknownSourceQuestion = Question::where('code', 'activation_lock')->firstOrFail();

        foreach (Question::all() as $question) {
            $option = $question->options()->where('code', 'normal')->firstOrFail();
            $session->answers()->create([
                'question_id' => $question->id,
                'question_option_id' => $option->id,
                'answer_state' => AssessmentAnswer::STATE_KNOWN,
                'evidence_source' => $question->is($unknownSourceQuestion) ? 'UNKNOWN' : 'DIRECT_INSPECTION',
            ]);
        }

        $result = app(ExpertEvaluationService::class)->evaluate($session);

        $this->assertSame(91.67, $result->data_completeness);
        $this->assertSame([], $result->active_rules);
        $this->assertSame('source_unknown', $result->unverified_data[0]['reason']);
        $this->assertNotContains(
            'activation_lock_normal',
            array_column($result->contributing_factors, 'fact_code')
        );
    }

    #[Test]
    public function numeric_evidence_is_accepted_and_persisted_for_rule_evaluation(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $deviceType = DeviceType::where('slug', 'android-smartphone')->firstOrFail();
        $this->post(route('assessments.store'), [
            'device_type_id' => $deviceType->id,
            'device_label' => 'Battery Test',
        ])->assertRedirect();

        $session = AssessmentSession::latest()->firstOrFail();
        $batteryQuestion = Question::where('code', 'battery_health')->firstOrFail();
        $batteryQuestion->update(['input_type' => 'NUMBER']);

        foreach (Question::all() as $question) {
            $answers[$question->id] = $question->is($batteryQuestion)
                ? ['selection' => '68', 'source' => 'SYSTEM_INFORMATION']
                : ['selection' => 'option:'.$question->options()->where('code', 'normal')->firstOrFail()->id, 'source' => 'DIRECT_INSPECTION'];
        }

        $this->post(route('assessments.evaluate', $session), ['answers' => $answers])
            ->assertRedirect(route('assessments.result', $session));

        $this->assertSame('68', $session->fresh()->answers()->where('question_id', $batteryQuestion->id)->value('observed_value'));
    }

    #[Test]
    public function expert_pivot_certainty_factor_is_used_by_the_fired_rule(): void
    {
        $session = $this->makeSession();
        $swellingQuestion = Question::where('code', 'battery_swelling')->firstOrFail();

        foreach (Question::all() as $question) {
            $option = $question->options()->where('code', $question->is($swellingQuestion) ? 'issue' : 'normal')->firstOrFail();
            $session->answers()->create([
                'question_id' => $question->id,
                'question_option_id' => $option->id,
                'answer_state' => AssessmentAnswer::STATE_KNOWN,
                'evidence_source' => 'DIRECT_INSPECTION',
            ]);
        }

        $rule = Rule::where('code', 'avoid_swollen_battery')->firstOrFail();
        $expert = $rule->experts()->firstOrFail();
        $rule->experts()->updateExistingPivot($expert->id, ['certainty_factor' => 0.5]);

        $result = app(ExpertEvaluationService::class)->evaluate($session);
        $firedRule = collect($result->active_rules)->firstWhere('code', 'avoid_swollen_battery');

        $this->assertSame(50.0, $firedRule['certainty_factor'] * 100);
        $this->assertSame($expert->name, $firedRule['experts'][0]['name']);
    }

    #[Test]
    public function not_applicable_is_excluded_and_not_tested_remains_unverified(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $session = $this->makeSession();
        $notApplicableQuestion = Question::where('code', 'activation_lock')->firstOrFail();
        $notTestedQuestion = Question::where('code', 'battery_health')->firstOrFail();
        $answers = [];

        foreach (Question::all() as $question) {
            if ($question->is($notApplicableQuestion)) {
                $answers[$question->id] = ['selection' => 'not_applicable'];

                continue;
            }

            if ($question->is($notTestedQuestion)) {
                $answers[$question->id] = ['selection' => 'not_tested'];

                continue;
            }

            $option = $question->options()->where('code', 'normal')->firstOrFail();
            $answers[$question->id] = [
                'selection' => 'option:'.$option->id,
                'source' => 'DIRECT_INSPECTION',
            ];
        }

        $this->post(route('assessments.evaluate', $session), ['answers' => $answers])
            ->assertRedirect(route('assessments.result', $session));

        $result = $session->fresh()->result;

        $this->assertSame(90.91, $result->data_completeness);
        $this->assertDatabaseHas('assessment_answers', [
            'assessment_session_id' => $session->id,
            'question_id' => $notApplicableQuestion->id,
            'answer_state' => AssessmentAnswer::STATE_NOT_APPLICABLE,
        ]);
        $this->assertDatabaseHas('assessment_answers', [
            'assessment_session_id' => $session->id,
            'question_id' => $notTestedQuestion->id,
            'answer_state' => AssessmentAnswer::STATE_NOT_TESTED,
        ]);
        $this->assertSame('NOT_TESTED', $result->unverified_data[0]['state']);
        $this->assertNotContains('NOT_APPLICABLE', array_column($result->unverified_data, 'state'));
    }

    #[Test]
    public function an_entirely_unverified_inspection_has_no_purchase_grade(): void
    {
        $session = $this->makeSession();

        foreach (Question::all() as $question) {
            $session->answers()->create([
                'question_id' => $question->id,
                'answer_state' => $question->sort_order % 2 === 0
                    ? AssessmentAnswer::STATE_UNKNOWN
                    : AssessmentAnswer::STATE_NOT_TESTED,
                'evidence_source' => 'UNKNOWN',
                'certainty_factor' => 0,
            ]);
        }

        $result = app(ExpertEvaluationService::class)->evaluate($session);
        $recommendation = app(\App\Services\PurchaseRecommendationService::class)->evaluate($result, [
            'has_purchase_price' => false,
            'has_repair_estimate' => false,
            'effective_cost_min' => null,
            'effective_cost_max' => null,
        ], null);

        $this->assertSame('unverified', $result->classification);
        $this->assertSame(0.0, $result->confidence_score);
        $this->assertNull($recommendation['overall_grade']);
        $this->assertSame('INSUFFICIENT_TECHNICAL_DATA', $recommendation['decision_status']);
    }

    private function makeSession(): AssessmentSession
    {
        return AssessmentSession::create([
            'device_type_id' => DeviceType::where('slug', 'android-smartphone')->value('id'),
            'status' => 'in_progress',
        ]);
    }
}
