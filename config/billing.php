<?php

return [
    // Desligado: ninguém entra em teste, ninguém é bloqueado e os planos não aparecem.
    'enabled' => (bool) env('BILLING_ENABLED', false),
    'trial_days' => 14,
    'trial_plan' => 'pro',
    // Tetos do teste, por organização, no lugar dos limites do plano.
    'trial_limits' => ['posts_per_month' => 30, 'storage_mb' => 5120, 'ai_generations' => 50],
    // Tolerância depois de uma cobrança que falhou ou de um período vencido.
    'grace_days' => 7,
    // Desconto do anual pelo número de marcas: mínimo => percentual.
    'volume_discounts' => [10 => 20, 5 => 10],
    'mercadopago' => [
        'access_token' => env('MERCADOPAGO_ACCESS_TOKEN'),
        'webhook_secret' => env('MERCADOPAGO_WEBHOOK_SECRET'),
    ],
];
