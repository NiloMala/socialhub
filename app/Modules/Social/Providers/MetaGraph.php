<?php

namespace App\Modules\Social\Providers;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Graph API da Meta (https://developers.facebook.com/docs/graph-api). */
class MetaGraph
{
    public const VERSION = 'v27.0';

    public const BASE = 'https://graph.facebook.com/'.self::VERSION;

    public const VIDEO_BASE = 'https://graph-video.facebook.com/'.self::VERSION;

    private const RATE_LIMIT_CODES = [4, 17, 32, 613, 80001, 80002];

    public function configured(): bool
    {
        return filled(config('services.meta.app_id')) && filled(config('services.meta.app_secret'))
            && filled(config('services.meta.config_id'));
    }

    public function get(string $path, #[\SensitiveParameter] string $token, array $query = []): array
    {
        return $this->send(fn (PendingRequest $http) => $http->get($path, $query + $this->auth($token)), false);
    }

    /** $publishing: a chamada cria o post visível; sem resposta, o resultado é desconhecido. */
    public function post(string $path, #[\SensitiveParameter] string $token, array $data, bool $publishing = false): array
    {
        return $this->send(fn (PendingRequest $http) => $http->asForm()->post($path, $data + $this->auth($token)), $publishing);
    }

    /** Pede à Meta que baixe o arquivo para o endereço de envio que ela mesma informou. */
    public function uploadFromUrl(string $uploadUrl, #[\SensitiveParameter] string $token, string $fileUrl): void
    {
        // O token só vai para o servidor de envio da própria Meta.
        if (! str_starts_with($uploadUrl, 'https://rupload.facebook.com/')) {
            throw ProviderException::unavailable();
        }

        $this->send(fn (PendingRequest $http) => $http->withHeaders(['Authorization' => 'OAuth '.$token, 'file_url' => $fileUrl])->post($uploadUrl), false);
    }

    /** Troca o código do login pelo token de usuário de longa duração. */
    public function exchangeCode(#[\SensitiveParameter] string $code, string $redirectUri): string
    {
        $app = ['client_id' => config('services.meta.app_id'), 'client_secret' => config('services.meta.app_secret')];
        $short = $this->send(fn (PendingRequest $http) => $http->get('oauth/access_token', $app + ['redirect_uri' => $redirectUri, 'code' => $code]), false);
        $long = $this->send(fn (PendingRequest $http) => $http->get('oauth/access_token', $app + [
            'grant_type' => 'fb_exchange_token', 'fb_exchange_token' => (string) ($short['access_token'] ?? ''),
        ]), false);

        return (string) ($long['access_token'] ?? '') ?: throw ProviderException::unavailable();
    }

    private function auth(#[\SensitiveParameter] string $token): array
    {
        return ['access_token' => $token, 'appsecret_proof' => hash_hmac('sha256', $token, (string) config('services.meta.app_secret'))];
    }

    private function send(Closure $request, bool $publishing): array
    {
        // Sem exceções automáticas: a URL pode levar token e segredo.
        $http = Http::baseUrl(self::BASE)->acceptJson()->connectTimeout(5)->timeout($publishing ? 60 : 20)->withoutRedirecting();

        try {
            $response = $request($http);
        } catch (ConnectionException) {
            throw $publishing ? ProviderException::unconfirmed() : ProviderException::unavailable();
        }

        return $this->data($response, $publishing);
    }

    private function data(Response $response, bool $publishing): array
    {
        if ($response->successful() && is_array($response->json())) {
            return $response->json();
        }

        $code = (int) $response->json('error.code');

        throw match (true) {
            in_array($code, [102, 190], true) => ProviderException::authFailed(),
            in_array($code, self::RATE_LIMIT_CODES, true) => ProviderException::rateLimited(),
            $response->status() >= 500 || $code === 0 => $publishing ? ProviderException::unconfirmed() : ProviderException::unavailable(),
            default => ProviderException::rejected($code),
        };
    }
}
