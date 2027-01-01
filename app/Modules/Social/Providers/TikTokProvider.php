<?php

namespace App\Modules\Social\Providers;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * TikTok (developers.tiktok.com/doc): Login Kit e envio de vídeo como rascunho para a
 * caixa de entrada. Quem publica é a pessoa, no aplicativo do TikTok.
 */
class TikTokProvider implements ConnectsByOAuth
{
    use PublishesOnce;

    public const API = 'https://open.tiktokapis.com/v2';

    public const SCOPES = 'user.info.basic,video.upload';

    private const ONE_CHUNK_MAX = 64 * 1024 * 1024;

    private const CHUNK = 10_000_000;

    public function key(): string
    {
        return 'tiktok';
    }

    public function configured(): bool
    {
        return filled(config('services.tiktok.client_key')) && filled(config('services.tiktok.client_secret'));
    }

    public function authorizeUrl(string $state): string
    {
        return 'https://www.tiktok.com/v2/auth/authorize/?'.http_build_query([
            'client_key' => config('services.tiktok.client_key'),
            'scope' => self::SCOPES,
            'response_type' => 'code',
            'redirect_uri' => config('services.tiktok.redirect'),
            'state' => $state,
            // Sem isto o TikTok devolve a conta já logada no navegador sem mostrar nada (Login Kit for Web).
            'disable_auto_auth' => 1,
        ]);
    }

    public function exchangeCode(#[\SensitiveParameter] string $code): ProviderSession
    {
        return $this->sessionFrom($this->token([
            'grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => config('services.tiktok.redirect'),
        ]));
    }

    public function session(string $id, string $username, #[\SensitiveParameter] string $access, #[\SensitiveParameter] string $refresh): ProviderSession
    {
        return new ProviderSession($id, mb_substr($username, 0, 190), $access, $refresh, self::API);
    }

    public function connect(string $identifier, #[\SensitiveParameter] string $secret): ProviderSession
    {
        throw ProviderException::authFailed();
    }

    /** O token de renovação é trocado a cada uso: o novo precisa ser guardado. */
    public function refresh(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): ProviderSession
    {
        return $this->sessionFrom($this->token(['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken]));
    }

    public function profile(ProviderSession $session): array
    {
        try {
            $user = $this->user($session->accessToken);
        } catch (ProviderException) {
            return [];
        }

        $picture = (string) ($user['avatar_url'] ?? '');

        return ['display_name' => $user['display_name'] ?? null, 'avatar_url' => $picture !== '' && strlen($picture) <= 2000 ? $picture : null];
    }

    /** A permissão básica não informa o @ da pessoa. */
    public function profileUrl(string $username): string
    {
        return 'https://www.tiktok.com/';
    }

    /** A revogação pede o token de acesso, então renova antes. */
    public function revoke(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): void
    {
        $access = (string) ($this->token(['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken])['access_token'] ?? '');

        if ($access !== '') {
            $this->attempt(fn () => Http::timeout(20)->asForm()->post(self::API.'/oauth/revoke/', $this->client() + ['token' => $access]));
        }
    }

    public function publish(ProviderSession $session, string $recordKey, PublishContent $content): PublishResult
    {
        $key = "tiktok-post:{$session->externalId}:{$recordKey}";

        if ($done = $this->published($key)) {
            return $done;
        }

        $video = $content->video ?? throw ProviderException::rejected(0);
        $disk = Storage::disk($video['disk']);
        $size = $disk->size($video['path']);
        // Regra do TikTok: até 64 MB vai inteiro; acima, em pedaços, com a sobra no último.
        $chunk = $size <= self::ONE_CHUNK_MAX ? $size : self::CHUNK;
        $count = max(1, intdiv($size, $chunk));

        return $this->once($key, function () use ($session, $video, $disk, $size, $chunk, $count) {
            $data = $this->attempt(fn () => $this->http($session->accessToken)->post(self::API.'/post/publish/inbox/video/init/', [
                'source_info' => ['source' => 'FILE_UPLOAD', 'video_size' => $size, 'chunk_size' => $chunk, 'total_chunk_count' => $count],
            ]))->json('data') ?? [];
            $url = (string) ($data['upload_url'] ?? '');

            if (! str_ends_with((string) parse_url($url, PHP_URL_HOST), '.tiktokapis.com') || empty($data['publish_id'])) {
                throw ProviderException::unavailable();
            }

            $stream = $disk->readStream($video['path']);

            for ($i = 0; $i < $count; $i++) {
                $first = $i * $chunk;
                $last = $i === $count - 1 ? $size - 1 : $first + $chunk - 1;
                // Um pedaço só: em fluxo, sem carregar o vídeo na memória.
                $body = $count === 1 ? $stream : stream_get_contents($stream, $last - $first + 1);
                $final = $i === $count - 1;
                $this->attempt(fn () => Http::timeout(480)
                    ->withHeaders(['Content-Range' => "bytes {$first}-{$last}/{$size}", 'Content-Length' => (string) ($last - $first + 1)])
                    ->withBody($body, $video['mime'])
                    // Só o último pedaço entrega o vídeo: antes dele, repetir não duplica.
                    ->put($url), $final);
            }

            return new PublishResult((string) $data['publish_id'], '');
        });
    }

    private function sessionFrom(array $data): ProviderSession
    {
        $access = (string) ($data['access_token'] ?? '');
        $refresh = (string) ($data['refresh_token'] ?? '');
        $id = (string) ($data['open_id'] ?? '');

        if ($access === '' || $refresh === '' || $id === '') {
            throw ProviderException::authFailed();
        }

        // Sem a permissão de envio a conta não serve para nada aqui.
        if (! str_contains((string) ($data['scope'] ?? ''), 'video.upload')) {
            throw ProviderException::authFailed();
        }

        return $this->session($id, (string) ($this->user($access)['display_name'] ?? 'TikTok'), $access, $refresh);
    }

    private function user(#[\SensitiveParameter] string $access): array
    {
        return (array) $this->attempt(fn () => $this->http($access)
            ->get(self::API.'/user/info/', ['fields' => 'open_id,display_name,avatar_url']))->json('data.user');
    }

    private function token(array $data): array
    {
        return (array) $this->attempt(fn () => Http::timeout(20)->asForm()->post(self::API.'/oauth/token/', $data + $this->client()))->json();
    }

    private function client(): array
    {
        return ['client_key' => config('services.tiktok.client_key'), 'client_secret' => config('services.tiktok.client_secret')];
    }

    private function http(#[\SensitiveParameter] string $token): PendingRequest
    {
        return Http::timeout(30)->withToken($token)->acceptJson();
    }

    /** @param Closure(): Response $send */
    private function attempt(Closure $send, bool $publishing = false): Response
    {
        try {
            $response = $send();
        } catch (ConnectionException) {
            throw $publishing ? ProviderException::unconfirmed() : ProviderException::unavailable();
        }

        // Alguns erros chegam com HTTP 200 e o código no corpo.
        $error = $response->json('error');
        $code = is_array($error) ? (string) ($error['code'] ?? 'ok') : (string) ($error ?? 'ok');

        if ($response->successful() && $code === 'ok') {
            return $response;
        }

        throw match (true) {
            $response->status() === 401 || in_array($code, ['access_token_invalid', 'scope_not_authorized', 'invalid_grant'], true) => ProviderException::authFailed(),
            $response->status() === 429 || $code === 'rate_limit_exceeded' || str_starts_with($code, 'spam_risk') => ProviderException::rateLimited(),
            $response->serverError() => $publishing ? ProviderException::unconfirmed() : ProviderException::unavailable(),
            default => ProviderException::rejected($response->status()),
        };
    }
}
