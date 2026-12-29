<?php

return [
    'api_key' => env('ANTHROPIC_API_KEY'),
    'model' => env('AI_TEXT_MODEL', 'claude-opus-5-6'),
    'effort' => env('AI_TEXT_EFFORT', 'medium'),
    'timeout' => (int) env('AI_TIMEOUT', 120),
    // Por organização e por mês (UTC), até existirem planos.
    'monthly_generations' => (int) env('AI_MONTHLY_GENERATIONS', 200),
    // USD por milhão de tokens [entrada, saída], para estimar custo.
    'pricing' => [
        'claude-opus-5-6' => [4.00, 20.00],
        'claude-opus-4-8' => [5.00, 25.00],
        'claude-sonnet-5-6' => [2.00, 10.00],
        'claude-haiku-5-5' => [0.10, 0.50],
    ],
];
