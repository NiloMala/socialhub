<?php

namespace App\Modules\Social\Providers;

use App\Support\Http\ApiException;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * API v5 do Pinterest (developers.pinterest.com e github.com/pinterest/api-description).
 * Publica Pins de uma imagem. No acesso de teste use a base de sandbox (PINTEREST_API_URL):
 * os Pins só aparecem para quem criou.
 */
class PinterestProvider implements ConnectsByOAuth
{
    use PublishesOnce;

    public const SCOPES = 'user_accounts:read,boards:read,boards:write,pins:read,pins:write';

    public function key(): string
    {
        return 'pinterest';
    }

    public function configured(): bool
    {
        return filled(config('services.pinterest.app_id')) && filled(config('services.pinterest.app_secret'));
    }

    public function authorizeUrl(string $state): string
    {
        return 'https://www.pinterest.com/oauth/?'.http_build_query([
            'client_id' => config('services.pinterest.app_id'),
            'redirect_uri' => config('services.pinterest.redirect'),
            'response_type' => 'code',
            'scope' => self::SCOPES,
            'state' => $state,
        ]);
    }

    public function exchangeCode(#[\SensitiveParameter] string $code): ProviderSession
    {
        return $this->token([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => config('services.pinterest.redirect'),
        ]);
    }

    public function connect(string $identifier, #[\SensitiveParameter] string $secret): ProviderSession
    {
        throw ProviderException::authFailed();
    }

    public function refresh(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): ProviderSession
    {
        return $this->token(['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken], $refreshToken);
    }

    public function profile(ProviderSession $session): array
    {
        try {
            $user = $this->user($session->accessToken);
        } catch (ProviderException) {
            return [];
        }

        $picture = (string) ($user['profile_image'] ?? '');

        return [
            'display_name' => ($user['business_name'] ?? null) ?: null,
            'avatar_url' => $picture !== '' && strlen($picture) <= 2000 ? $picture : null,
        ];
    }

    public function profileUrl(string $username): string
    {
        return 'https://www.pinterest.com/'.rawurlencode($username).'/';
    }

    public function revoke(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): void {}

    /** @return list<array{id: string, name: string}> */
    public function boards(ProviderSession $session): array
    {
        $items = $this->attempt(fn () => Http::timeout(20)->withToken($session->accessToken)
            ->get($this->base().'/boards', ['page_size' => 250]))->json('items') ?? [];

        return array_values(array_map(fn (array $b) => ['id' => (string) $b['id'], 'name' => (string) $b['name']], $items));
    }

    public function publish(ProviderSession $session, string $recordKey, PublishContent $content): PublishResult
    {
        if (count($content->images) !== 1) {
            throw new ApiException('validation_failed', 'O Pinterest recebe exatamente uma imagem.', 422);
        }

        $key = "pinterest-pin:{$session->externalId}:{$recordKey}";

        if ($done = $this->published($key)) {
            return $done;
        }

        $board = $content->board ?? $this->onlyBoard($session);
        $image = $content->images[0];
        $lines = preg_split('/\R/u', trim($content->text), 2);
        preg_match('#https?://\S+#u', $content->text, $link);

        return $this->once($key, function () use ($session, $board, $image, $content, $lines, $link) {
            $id = (string) ($this->attempt(fn () => Http::timeout(60)->withToken($session->accessToken)->post($this->base().'/pins', array_filter([
                'board_id' => $board,
                'title' => mb_substr($lines[0] ?? '', 0, 100),
                'description' => $content->text,
                'link' => rtrim($link[0] ?? '', '.,;!?)'),
                'alt_text' => mb_substr((string) $image['alt'], 0, 500),
                'media_source' => [
                    'source_type' => 'image_base64',
                    'content_type' => $image['mime'],
                    'data' => base64_encode($image['contents']),
                ],
            ], fn ($v) => $v !== '')), true)->json('id') ?: throw ProviderException::unconfirmed());

            return new PublishResult($id, "https://www.pinterest.com/pin/{$id}/");
        });
    }

    private function onlyBoard(ProviderSession $session): string
    {
        $boards = $this->boards($session);

        return count($boards) === 1 ? $boards[0]['id'] : throw new ApiException(
            'board_required',
            $boards === [] ? 'Crie uma pasta no Pinterest antes de publicar.' : 'Escolha na conta do Pinterest em qual pasta publicar.',
            422,
        );
    }

    /** @param array<string, string> $data */
    private function token(array $data, #[\SensitiveParameter] string $currentRefresh = ''): ProviderSession
    {
        $response = $this->attempt(fn () => $this->client()->post($this->base().'/oauth/token', $data));
        $access = (string) $response->json('access_token') ?: throw ProviderException::authFailed();
        $refresh = (string) $response->json('refresh_token') ?: $currentRefresh;
        $user = $this->user($access);

        return new ProviderSession(
            (string) $user['id'], mb_substr((string) ($user['username'] ?? $user['id']), 0, 190),
            $access, $refresh, $this->base(),
        );
    }

    private function client(): PendingRequest
    {
        return Http::timeout(20)->asForm()
            ->withBasicAuth((string) config('services.pinterest.app_id'), (string) config('services.pinterest.app_secret'));
    }

    private function user(#[\SensitiveParameter] string $token): array
    {
        $user = (array) $this->attempt(fn () => Http::timeout(20)->withToken($token)->get($this->base().'/user_account'))->json();

        return isset($user['id']) ? $user : throw ProviderException::authFailed();
    }

    private function base(): string
    {
        return rtrim((string) config('services.pinterest.api_url'), '/');
    }

    /** @param Closure(): Response $send */
    private function attempt(Closure $send, bool $publishing = false): Response
    {
        try {
            $response = $send();
        } catch (ConnectionException) {
            throw $publishing ? ProviderException::unconfirmed() : ProviderException::unavailable();
        }

        if ($response->successful()) {
            return $response;
        }

        throw match (true) {
            $response->status() === 401 => ProviderException::authFailed(),
            $response->status() === 429 => ProviderException::rateLimited(),
            $response->serverError() => $publishing ? ProviderException::unconfirmed() : ProviderException::unavailable(),
            default => ProviderException::rejected((int) $response->json('code')),
        };
    }
}
