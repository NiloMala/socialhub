<?php

namespace App\Modules\Social\Providers;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/**
 * Threads API (developers.facebook.com/docs/threads). Usa o ID e a chave próprios do Threads,
 * que são diferentes dos do app da Meta.
 */
class ThreadsProvider implements ConnectsByOAuth, ProvidesMetrics
{
    use PublishesOnce;

    public const BASE = 'https://graph.threads.com/v1.0';

    public const SCOPES = 'threads_basic,threads_content_publish,threads_manage_insights';

    public function key(): string
    {
        return 'threads';
    }

    public function configured(): bool
    {
        return filled(config('services.threads.app_id')) && filled(config('services.threads.app_secret'));
    }

    public function authorizeUrl(string $state): string
    {
        return 'https://threads.com/oauth/authorize?'.http_build_query([
            'client_id' => config('services.threads.app_id'),
            'redirect_uri' => config('services.threads.redirect'),
            'scope' => self::SCOPES,
            'response_type' => 'code',
            'state' => $state,
        ]);
    }

    public function exchangeCode(#[\SensitiveParameter] string $code): ProviderSession
    {
        $short = (string) $this->attempt(fn () => Http::timeout(20)->asForm()->post('https://graph.threads.com/oauth/access_token', [
            'client_id' => config('services.threads.app_id'),
            'client_secret' => config('services.threads.app_secret'),
            'grant_type' => 'authorization_code',
            'redirect_uri' => config('services.threads.redirect'),
            'code' => preg_replace('/#_$/', '', $code),
        ]))->json('access_token') ?: throw ProviderException::authFailed();

        // O token curto vale uma hora; o longo, 60 dias.
        $token = (string) $this->attempt(fn () => Http::timeout(20)->get('https://graph.threads.com/access_token', [
            'grant_type' => 'th_exchange_token',
            'client_secret' => config('services.threads.app_secret'),
            'access_token' => $short,
        ]))->json('access_token') ?: throw ProviderException::authFailed();
        $user = $this->user('me', $token);

        return $this->session((string) $user['id'], (string) ($user['username'] ?? $user['id']), $token);
    }

    public function session(string $id, string $username, #[\SensitiveParameter] string $token): ProviderSession
    {
        return new ProviderSession($id, mb_substr($username, 0, 190), $token, $id.'|'.$token, self::BASE);
    }

    public function connect(string $identifier, #[\SensitiveParameter] string $secret): ProviderSession
    {
        throw ProviderException::authFailed();
    }

    public function refresh(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): ProviderSession
    {
        [$id, $token] = array_pad(explode('|', $refreshToken, 2), 2, '');
        $user = $this->user($id, $token);

        try {
            $token = (string) $this->attempt(fn () => Http::timeout(20)->get('https://graph.threads.com/refresh_access_token', [
                'grant_type' => 'th_refresh_token', 'access_token' => $token,
            ]))->json('access_token') ?: $token;
        } catch (ProviderException $e) {
            // Token com menos de 24 horas não pode ser renovado: segue o atual.
            if ($e->errorCode !== 'provider_rejected') {
                throw $e;
            }
        }

        return $this->session($id, (string) ($user['username'] ?? $id), $token);
    }

    public function profile(ProviderSession $session): array
    {
        try {
            $user = $this->user($session->externalId, $session->accessToken);
        } catch (ProviderException) {
            return [];
        }

        $picture = (string) ($user['threads_profile_picture_url'] ?? '');

        return ['display_name' => $user['name'] ?? null, 'avatar_url' => $picture !== '' && strlen($picture) <= 2000 ? $picture : null];
    }

    public function profileUrl(string $username): string
    {
        return 'https://www.threads.com/@'.rawurlencode($username);
    }

    public function revoke(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): void {}

    public function publish(ProviderSession $session, string $recordKey, PublishContent $content): PublishResult
    {
        $key = "threads-post:{$session->externalId}:{$recordKey}";

        if ($done = $this->published($key)) {
            return $done;
        }

        // Fora da trava: nada fica visível antes do threads_publish.
        $container = $this->container($session, $content);
        $this->waitFor($container, $session->accessToken);

        return $this->once($key, function () use ($session, $container) {
            $id = (string) ($this->attempt(fn () => Http::timeout(30)->withToken($session->accessToken)->asForm()
                ->post(self::BASE."/{$session->externalId}/threads_publish", ['creation_id' => $container]), true)->json('id')
                ?: throw ProviderException::unconfirmed());

            try {
                $url = (string) $this->get($id, $session->accessToken, ['fields' => 'permalink'])->json('permalink');
            } catch (ProviderException) {
                $url = ''; // já publicado: falta só o link
            }

            return new PublishResult($id, $url ?: $this->profileUrl($session->username));
        });
    }

    public function accountMetrics(ProviderSession $session): array
    {
        $data = $this->get("{$session->externalId}/threads_insights", $session->accessToken, ['metric' => 'followers_count'])->json('data');
        $followers = $data[0]['total_value']['value'] ?? null;

        return ['followers' => is_int($followers) ? $followers : null, 'following' => null, 'posts_count' => null];
    }

    public function postMetrics(ProviderSession $session, array $externalIds): array
    {
        $metrics = [];

        foreach (array_slice($externalIds, 0, 100) as $id) {
            try {
                $data = $this->get("{$id}/insights", $session->accessToken, ['metric' => 'likes,replies,reposts,quotes'])->json('data') ?? [];
            } catch (ProviderException $e) {
                if ($e->errorCode !== 'provider_rejected') {
                    throw $e;
                }

                continue;
            }

            $values = array_column(array_map(fn (array $m) => ['name' => $m['name'] ?? '', 'value' => $m['values'][0]['value'] ?? null], $data), 'value', 'name');
            $metrics[(string) $id] = [
                'likes' => $values['likes'] ?? null, 'replies' => $values['replies'] ?? null,
                'reposts' => $values['reposts'] ?? null, 'quotes' => $values['quotes'] ?? null, 'bookmarks' => null,
            ];
        }

        return $metrics;
    }

    private function container(ProviderSession $session, PublishContent $content): string
    {
        $create = fn (array $data) => (string) ($this->attempt(fn () => Http::timeout(60)->withToken($session->accessToken)->asForm()
            ->post(self::BASE."/{$session->externalId}/threads", array_filter($data, fn ($v) => $v !== '')))->json('id')
            ?: throw ProviderException::unavailable());

        if ($content->video) {
            return $create(['media_type' => 'VIDEO', 'video_url' => $content->video['url'], 'text' => $content->text]);
        }
        if ($content->images === []) {
            return $create(['media_type' => 'TEXT', 'text' => $content->text]);
        }
        if (count($content->images) === 1) {
            return $create(['media_type' => 'IMAGE', 'image_url' => $content->images[0]['url'], 'text' => $content->text]);
        }

        $children = array_map(fn (array $image) => $create(['media_type' => 'IMAGE', 'image_url' => $image['url'], 'is_carousel_item' => 'true']), $content->images);

        foreach ($children as $child) {
            $this->waitFor($child, $session->accessToken);
        }

        return $create(['media_type' => 'CAROUSEL', 'children' => implode(',', $children), 'text' => $content->text]);
    }

    private function waitFor(string $container, #[\SensitiveParameter] string $token): void
    {
        for ($attempt = 0; $attempt < 60; $attempt++) {
            $status = $this->get($container, $token, ['fields' => 'status'])->json('status');

            if ($status === 'FINISHED' || $status === 'PUBLISHED') {
                return;
            }
            if ($status === 'ERROR' || $status === 'EXPIRED') {
                throw ProviderException::rejected(0);
            }

            Sleep::for(5)->seconds();
        }

        throw ProviderException::unavailable();
    }

    private function user(string $id, #[\SensitiveParameter] string $token): array
    {
        $data = (array) $this->get($id, $token, ['fields' => 'id,username,name,threads_profile_picture_url'])->json();

        return isset($data['id']) ? $data : throw ProviderException::authFailed();
    }

    private function get(string $path, #[\SensitiveParameter] string $token, array $query): Response
    {
        return $this->attempt(fn () => Http::timeout(20)->withToken($token)->get(self::BASE.'/'.$path, $query));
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

        $code = (int) $response->json('error.code');

        throw match (true) {
            $response->status() === 401 || $code === 190 => ProviderException::authFailed(),
            $response->status() === 429 => ProviderException::rateLimited(),
            $response->serverError() => $publishing ? ProviderException::unconfirmed() : ProviderException::unavailable(),
            default => ProviderException::rejected($code),
        };
    }
}
