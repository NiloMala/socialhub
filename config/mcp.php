<?php

return [
    // Para onde um agente pode receber a autorização. Cadastro de cliente é aberto, então a lista é fechada.
    'redirect_domains' => [
        'https://chatgpt.com',
        'https://chat.openai.com',
        'https://claude.ai',
        'https://claude.com',
        // Gemini: endereços de retorno documentados pelo Google, só a parte de conectores MCP.
        'https://oauth-redirect.googleusercontent.com/r/user_bound_custom-mcp-',
        'https://oauth-redirect.googleusercontent.com/a/user_bound_custom-mcp-',
        'https://oauth-redirect-sandbox.googleusercontent.com/r/user_bound_custom-mcp-',
        'https://oauth-redirect-sandbox.googleusercontent.com/a/user_bound_custom-mcp-',
        'https://oauth-redirect-test.googleusercontent.com/r/user_bound_custom-mcp-',
        'https://oauth-redirect-test.googleusercontent.com/a/user_bound_custom-mcp-',
        'http://localhost',
        'http://127.0.0.1',
    ],

    'custom_schemes' => [],

    'authorization_server' => null,
];
