<?php

return [
    // Endereço do front usado nos links de e-mail e redirecionamentos.
    'frontend_url' => rtrim((string) env('FRONTEND_URL', env('APP_URL', 'http://localhost:8000')), '/'),

    'media' => [
        'disk' => env('MEDIA_DISK', 'local'),
        'quota_mb' => (int) env('MEDIA_QUOTA_MB', 5120), // por organização, até existirem planos
        'max_image_mb' => (int) env('MEDIA_MAX_IMAGE_MB', 10),
        'max_video_mb' => (int) env('MEDIA_MAX_VIDEO_MB', 100),
    ],

    // Versão dos termos aceita no cadastro. Mude ao publicar um texto novo.
    'terms_version' => env('TERMS_VERSION', '2026-12-30'),

    // Identificação mostrada na política de privacidade.
    'legal' => [
        'name' => env('LEGAL_NAME', 'AuroraTech'),
        'document' => env('LEGAL_DOCUMENT'),
        'email' => env('LEGAL_EMAIL', 'contato@socialhub.teatende.online'),
    ],

    'retention' => [
        'audit_months' => (int) env('RETENTION_AUDIT_MONTHS', 12),
        'notification_days' => (int) env('RETENTION_NOTIFICATION_DAYS', 90),
    ],

    // Link de conexão do cliente: redes que a plataforma ainda analisa não ganham botão.
    'connection_link' => [
        'pending' => array_filter(explode(',', (string) env('CONNECTION_LINK_PENDING', 'instagram,facebook,threads'))),
        'soon' => array_filter(explode(',', (string) env('CONNECTION_LINK_SOON', 'pinterest'))),
    ],

    'default_timezone' => 'America/Sao_Paulo',
    'default_locale' => 'pt_BR',
    'locales' => ['pt_BR', 'en', 'es'],
];
