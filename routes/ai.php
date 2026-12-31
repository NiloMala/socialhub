<?php

use App\Modules\Developers\Mcp\SocialHubServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

// Descoberta e cadastro de clientes OAuth (ChatGPT, Claude).
Route::middleware('throttle:30,1')->group(fn () => Mcp::oauthRoutes());

// Transporte Streamable HTTP, com chave de API ou token OAuth.
Mcp::web('/mcp', SocialHubServer::class)
    ->middleware(['throttle:api', 'api-or-session:key', 'organization']);
