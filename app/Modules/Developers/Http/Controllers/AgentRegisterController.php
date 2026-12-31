<?php

namespace App\Modules\Developers\Http\Controllers;

use Illuminate\Support\Str;
use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController;

/**
 * Cadastro de cliente do pacote, com duas diferenças: aceita prefixo de caminho terminado em "-"
 * (o Gemini volta por um endereço do Google compartilhado, só os de conectores MCP interessam)
 * e recusa ".." no destino.
 */
class AgentRegisterController extends OAuthRegisterController
{
    protected function isValidRedirectUri(string $value): bool
    {
        return ! str_contains(rawurldecode($value), '..') && parent::isValidRedirectUri($value);
    }

    protected function allowedDomains(): array
    {
        return collect(config('mcp.redirect_domains', []))
            ->map(fn (string $domain) => Str::endsWith($domain, ['/', '-']) ? $domain : "{$domain}/")
            ->all();
    }
}
