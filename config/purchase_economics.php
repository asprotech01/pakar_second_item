
<?php

return [
    'target_savings_margin' => 0.05,
    'ai_estimation_safety_margin' => 0.10,
    'market_value_max_age_days' => 60,
    'max_tolerated_issues' => 2,
    'max_repair_cost_ratio' => 0.35,

    'hard_blocker_fact_codes' => [
        'battery_swelling_issue',
        'activation_lock_issue',
        'liquid_damage_issue',
        'imei_blocked_issue',
        'mdm_fintech_lock_issue',
    ],

    'high_risk_levels' => ['high', 'critical'],
];
