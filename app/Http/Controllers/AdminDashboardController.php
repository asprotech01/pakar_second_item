<?php

namespace App\Http\Controllers;

use App\Models\AssessmentSession;
use App\Models\DeviceType;
use App\Models\Expert;
use App\Models\Fact;
use App\Models\Rule;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $totalAssessments = AssessmentSession::query()->count();
        $completedAssessments = AssessmentSession::query()->where('status', 'evaluated')->count();
        $totalRules = Rule::query()->count();
        $validatedRules = Rule::query()->whereHas('experts')->count();

        return view('admin.dashboard', [
            'stats' => [
                'assessments_total' => $totalAssessments,
                'assessments_completed' => $completedAssessments,
                'facts_total' => Fact::query()->count(),
                'rules_total' => $totalRules,
                'rules_active' => Rule::query()->where('is_active', true)->count(),
                'rules_validated' => $validatedRules,
                'device_types_total' => DeviceType::query()->count(),
                'experts_total' => Expert::query()->count(),
            ],
            'recentAssessments' => AssessmentSession::query()
                ->with(['deviceType', 'result', 'user', 'device'])
                ->latest()
                ->limit(8)
                ->get(),
        ]);
    }
}
