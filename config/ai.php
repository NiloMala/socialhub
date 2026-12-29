<?php

return [
    'api_key' => env('ANTHROPIC_API_KEY'),
    'model' => env('AI_TEXT_MODEL', 'claude-opus-5-6'),
    'effort' => env('AI_TEXT_EFFORT', 'medium'),
    // claude ou muse, quando o usuário não escolhe.
    'default_provider' => env('AI_TEXT_PROVIDER', 'claude'),
    // Meta Model API (https://dev.meta.ai).
    'muse' => [
        'api_key' => env('META_MODEL_API_KEY'),
        'base_url' => env('META_MODEL_API_URL', 'https://api.meta.ai/v1'),
        'model' => env('META_TEXT_MODEL', 'muse-spark-1.3'),
        'image_model' => env('META_IMAGE_MODEL', 'muse-image-2.0'),
        'image_cost_usd_micros' => 10_000, // US$ 0,01 por imagem
    ],
    'timeout' => (int) env('AI_TIMEOUT', 120),
    // Por organização e por mês (UTC), até existirem planos.
    'monthly_generations' => (int) env('AI_MONTHLY_GENERATIONS', 200),
    // USD por milhão de tokens [entrada, saída], para estimar custo.
    'pricing' => [
        'claude-opus-5-6' => [4.00, 20.00],
        'claude-opus-4-8' => [5.00, 25.00],
        'claude-sonnet-5-6' => [2.00, 10.00],
        'claude-haiku-5-5' => [0.10, 0.50],
        'muse-spark-1.3' => [1.25, 4.25],
    ],
];
