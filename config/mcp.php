<?php

return [
    // Para onde um agente pode receber a autorização. Cadastro de cliente é aberto, então a lista é fechada.
    'redirect_domains' => [
        'https://chatgpt.com',
        'https://chat.openai.com',
        'https://claude.ai',
        'https://claude.com',
        'http://localhost',
        'http://127.0.0.1',
    ],

    'custom_schemes' => [],

    'authorization_server' => null,
];
