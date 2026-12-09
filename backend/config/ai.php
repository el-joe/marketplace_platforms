<?php

/*
|--------------------------------------------------------------------------
| Nawy AI platform (AI-00)
|--------------------------------------------------------------------------
| Fallback defaults only. Every value here is managed from Admin → Settings → Integrations → "AI (OpenAI)"
| (App\Support\ServiceSettings group "ai"); a filled setting overrides the value below at boot.
| No env() on purpose: the owner manages keys, models, budgets and toggles from the admin panel.
| The provider itself (mock | openai) is `services.ai_provider` (setting `ai_provider`).
|
| Model IDs checked against https://developers.openai.com/api/docs/models and /pricing on 2026-12-01.
*/

return [
    // Global kill switch: false hides every AI entry point and makes every AI endpoint answer 503.
    'enabled' => true,

    'openai' => [
        'api_key' => '',
        'organization' => '',
        'project' => '',
        'base_url' => 'https://api.openai.com/v1',
        'timeout' => 60,          // seconds, text / vision / embeddings
        'image_timeout' => 170,   // seconds, image edits (try-on) — the `ai` queue worker runs with --timeout=180
    ],

    'models' => [
        'writing' => 'gpt-6.1-terra',
        'translate' => 'gpt-6-luna',
        'vision' => 'gpt-6.1-terra',
        'assistant' => 'gpt-6.2-sol',
        'classify' => 'gpt-6-luna',
        'insights' => 'gpt-6.2-sol',
        'embedding' => 'text-embedding-3-small',
        'image_edit' => 'gpt-image-2.6-flare',
        'moderation' => 'omni-moderation-latest',
    ],

    'embedding_dimensions' => 512,

    // Hard monthly cap for all AI spend in USD (0 = no cap). Client default suggestion: 350–550 USD for the UAE pilot.
    'monthly_budget_usd' => 500,
    'budget_alert_percent' => 80,

    // Per-feature switches (admin settings ai_feature_*).
    'features' => [
        'writing' => true,        // M2-09 write / improve
        'translate' => true,      // M2-09 AR↔EN
        'image_search' => true,   // M1-09
        'assistant' => true,      // M2-35 A
        'categorise' => true,     // M2-35 B
        'pricing' => true,        // M2-35 C
        'insights' => true,       // M2-35 D
        'tryon' => true,          // M2-10
    ],

    // Guest access to costly storefront features (client default: try-on for signed-in customers only).
    'guests' => [
        'image_search' => true,
        'assistant' => true,
        'tryon' => false,
    ],

    // Live try-on types (categories.tryon_type). Plan M2-10: glasses + watches first; others after a bake-off.
    'tryon_types' => 'glasses,watch',

    'limits' => [
        'tryon_daily_per_customer' => 3,
        'image_search_daily_per_actor' => 30,
        'assistant_daily_per_actor' => 50,
        'free_monthly_writing_credits' => 50, // vendors / marketers, AI write + translate
    ],

    // Item 20 (client 9 Dec 2026): after a vendor's free monthly credits, each AI use is charged to the vendor
    // (deducted at the next payout). Admin → Settings → Integrations → AI. 0 = no cap.
    'vendor_cost_share' => [
        'mode' => 'none', // none | percent | fixed
        'percent' => 0.0,
        'fixed_per_use' => 0.0, // USD
        'monthly_usage_cap' => 0, // paid uses per vendor per month
        'monthly_spend_cap_usd' => 0.0,
    ],

    // USD per 1M tokens, Standard tier (https://developers.openai.com/api/docs/pricing, 2026-12-01).
    // Used only when a model has no row in ai_model_prices (Admin → AI → Prices).
    'prices' => [
        'gpt-6.2-astra' => ['input' => 8.00, 'cached' => 0.40, 'output' => 40.00],
        'gpt-6.2-sol' => ['input' => 2.00, 'cached' => 0.10, 'output' => 10.00],
        'gpt-6.1-terra' => ['input' => 1.00, 'cached' => 0.05, 'output' => 5.00],
        'gpt-6-luna' => ['input' => 0.10, 'cached' => 0.01, 'output' => 0.50],
        'text-embedding-3-small' => ['input' => 0.02, 'cached' => 0.02, 'output' => 0.0],
        'text-embedding-3-large' => ['input' => 0.13, 'cached' => 0.13, 'output' => 0.0],
        'gpt-image-2.6-flare' => ['input' => 5.00, 'cached' => 1.25, 'output' => 0.0, 'image_input' => 8.00, 'image_output' => 30.00],
        'gpt-image-2.6-sunburst' => ['input' => 5.00, 'cached' => 1.25, 'output' => 0.0, 'image_input' => 8.00, 'image_output' => 30.00],
        'omni-moderation-latest' => ['input' => 0.0, 'cached' => 0.0, 'output' => 0.0],
    ],
];
