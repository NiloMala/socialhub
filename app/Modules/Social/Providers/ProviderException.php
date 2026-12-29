<?php

namespace App\Modules\Social\Providers;

use App\Support\Http\ApiException;

/** Falha do provedor. A mensagem é nossa: nunca repassa o corpo da resposta externa. */
class ProviderException extends ApiException
{
    public static function authFailed(): self
    {
        return new self('provider_auth_failed', 'A rede recusou o usuário ou a senha de app.', 422);
    }

    public static function accountUnavailable(): self
    {
        return new self('provider_account_unavailable', 'A conta está indisponível ou não é suportada.', 422);
    }

    public static function rateLimited(): self
    {
        return new self('provider_rate_limited', 'A rede pediu para aguardar antes de tentar de novo.', 429);
    }

    public static function unavailable(): self
    {
        return new self('provider_unavailable', 'A rede não respondeu. Tente novamente.', 503);
    }
}
