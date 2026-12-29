<?php

use App\Modules\Developers\Mcp\SocialHubServer;
use Laravel\Mcp\Facades\Mcp;

// Transporte Streamable HTTP, somente com chave de API.
Mcp::web('/mcp', SocialHubServer::class)
    ->middleware(['throttle:api', 'api-or-session:key', 'organization']);
