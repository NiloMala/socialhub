<?php

namespace App\Modules\Social\Providers;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * AT Protocol via XRPC. Esquemas: github.com/bluesky-social/atproto (lexicons).
 * Autenticação por senha de app; OAuth é o próximo passo (docs/SOCIAL_PROVIDERS.md).
 */
class BlueskyProvider implements ProvidesMetrics, SocialProvider
{
    private const ENTRYWAY = 'https://bsky.social';

    public function key(): string
    {
        return 'bluesky';
    }

    public function connect(string $identifier, #[\SensitiveParameter] string $secret): ProviderSession
    {
        return $this->session($this->send(fn () => $this->http(self::ENTRYWAY)->post(
            'com.atproto.server.createSession',
            ['identifier' => $identifier, 'password' => $secret],
        )));
    }

    public function refresh(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): ProviderSession
    {
        return $this->session($this->send(fn () => $this->http($serviceUrl)
            ->withToken($refreshToken)
            ->send('POST', 'com.atproto.server.refreshSession')));
    }

    public function profile(ProviderSession $session): array
    {
        try {
            $response = $this->http($session->serviceUrl)->withToken($session->accessToken)
                ->get('app.bsky.actor.getProfile', ['actor' => $session->externalId]);
        } catch (Throwable) {
            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        $name = $response->json('displayName');
        $avatar = $response->json('avatar');

        return [
            'display_name' => is_string($name) && $name !== '' ? mb_substr($name, 0, 190) : null,
            'avatar_url' => is_string($avatar) && str_starts_with($avatar, 'https://') && strlen($avatar) <= 500 ? $avatar : null,
        ];
    }

    public function revoke(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): void
    {
        $this->send(fn () => $this->http($serviceUrl)->withToken($refreshToken)->send('POST', 'com.atproto.server.deleteSession'));
    }

    public function profileUrl(string $username): string
    {
        return 'https://bsky.app/profile/'.rawurlencode($username);
    }

    public function publish(ProviderSession $session, string $recordKey, PublishContent $content): PublishResult
    {
        if ($existing = $this->existing($session, $recordKey)) {
            return $existing;
        }

        $record = [
            '$type' => 'app.bsky.feed.post',
            'text' => $content->text,
            'createdAt' => now()->utc()->format('Y-m-d\TH:i:s.v\Z'),
        ];

        if ($facets = $this->facets($content->text)) {
            $record['facets'] = $facets;
        }

        if ($content->images !== []) {
            $record['embed'] = [
                '$type' => 'app.bsky.embed.images',
                'images' => array_map(fn (array $image) => [
                    'image' => $this->uploadBlob($session, $image['contents'], $image['mime']),
                    'alt' => $image['alt'],
                    'aspectRatio' => ['width' => $image['width'], 'height' => $image['height']],
                ], $content->images),
            ];
        }

        $response = $this->send(fn () => $this->http($session->serviceUrl)->withToken($session->accessToken)
            ->post('com.atproto.repo.createRecord', [
                'repo' => $session->externalId,
                'collection' => 'app.bsky.feed.post',
                'rkey' => $recordKey,
                'record' => $record,
            ]));

        return $this->result($session, $recordKey, (string) $response->json('uri'));
    }

    public function accountMetrics(ProviderSession $session): array
    {
        $data = $this->send(fn () => $this->http($session->serviceUrl)->withToken($session->accessToken)
            ->get('app.bsky.actor.getProfile', ['actor' => $session->externalId]))->json();

        return [
            'followers' => $this->count($data['followersCount'] ?? null),
            'following' => $this->count($data['followsCount'] ?? null),
            'posts_count' => $this->count($data['postsCount'] ?? null),
        ];
    }

    public function postMetrics(ProviderSession $session, array $externalIds): array
    {
        $metrics = [];

        // getPosts aceita até 25; o XRPC espera o parâmetro repetido.
        foreach (array_chunk($externalIds, 25) as $chunk) {
            $query = implode('&', array_map(fn ($uri) => 'uris='.rawurlencode($uri), $chunk));
            $posts = $this->send(fn () => $this->http($session->serviceUrl)->withToken($session->accessToken)
                ->get('app.bsky.feed.getPosts?'.$query))->json('posts');

            foreach ((array) $posts as $post) {
                if (is_string($post['uri'] ?? null)) {
                    $metrics[$post['uri']] = [
                        'likes' => $this->count($post['likeCount'] ?? null),
                        'replies' => $this->count($post['replyCount'] ?? null),
                        'reposts' => $this->count($post['repostCount'] ?? null),
                        'quotes' => $this->count($post['quoteCount'] ?? null),
                        'bookmarks' => $this->count($post['bookmarkCount'] ?? null),
                    ];
                }
            }
        }

        return $metrics;
    }

    private function count(mixed $value): ?int
    {
        return is_int($value) && $value >= 0 ? $value : null;
    }

    private function existing(ProviderSession $session, string $recordKey): ?PublishResult
    {
        try {
            $response = $this->http($session->serviceUrl)->withToken($session->accessToken)
                ->get('com.atproto.repo.getRecord', [
                    'repo' => $session->externalId, 'collection' => 'app.bsky.feed.post', 'rkey' => $recordKey,
                ]);
        } catch (ConnectionException) {
            throw ProviderException::unavailable();
        }

        if ($response->successful()) {
            return $this->result($session, $recordKey, (string) $response->json('uri'));
        }

        if ($response->json('error') === 'RecordNotFound') {
            return null;
        }

        // Sem certeza de que não existe, não publicamos.
        $this->send(fn () => $response);

        return null;
    }

    private function result(ProviderSession $session, string $recordKey, string $uri): PublishResult
    {
        if (! str_starts_with($uri, 'at://')) {
            throw ProviderException::unavailable();
        }

        return new PublishResult($uri, $this->profileUrl($session->username).'/post/'.$recordKey);
    }

    private function uploadBlob(ProviderSession $session, string $contents, string $mime): array
    {
        $blob = $this->send(fn () => $this->http($session->serviceUrl)->withToken($session->accessToken)
            ->timeout(60)->withBody($contents, $mime)->post('com.atproto.repo.uploadBlob'))->json('blob');

        return is_array($blob) ? $blob : throw ProviderException::unavailable();
    }

    /** Links e hashtags clicáveis. Os índices são em bytes, como o lexicon exige. */
    private function facets(string $text): array
    {
        $facets = [];
        $add = function (string $match, int $start, array $feature) use (&$facets) {
            $facets[] = [
                'index' => ['byteStart' => $start, 'byteEnd' => $start + strlen($match)],
                'features' => [$feature],
            ];
        };

        preg_match_all('#https?://[^\s<>"]+[^\s<>".,;:!?)\]]#u', $text, $links, PREG_OFFSET_CAPTURE);
        foreach ($links[0] as [$url, $start]) {
            $add($url, $start, ['$type' => 'app.bsky.richtext.facet#link', 'uri' => $url]);
        }

        preg_match_all('/(?<=^|\s)#(?!\d+(?:\s|$))[\p{L}\p{N}_]{1,64}/u', $text, $tags, PREG_OFFSET_CAPTURE);
        foreach ($tags[0] as [$tag, $start]) {
            $add($tag, $start, ['$type' => 'app.bsky.richtext.facet#tag', 'tag' => mb_substr($tag, 1)]);
        }

        return $facets;
    }

    private function http(string $serviceUrl): PendingRequest
    {
        return Http::baseUrl($serviceUrl.'/xrpc')->acceptJson()->connectTimeout(5)->timeout(15)->withoutRedirecting();
    }

    private function send(Closure $request): Response
    {
        try {
            $response = $request();
        } catch (ConnectionException) {
            throw ProviderException::unavailable();
        }

        if ($response->successful()) {
            return $response;
        }

        $error = $response->json('error');

        throw match (true) {
            $response->status() === 429 => ProviderException::rateLimited(),
            $error === 'AccountTakedown' => ProviderException::accountUnavailable(),
            $response->status() === 401,
            in_array($error, ['AuthenticationRequired', 'ExpiredToken', 'InvalidToken', 'AuthFactorTokenRequired'], true) => ProviderException::authFailed(),
            default => ProviderException::unavailable(),
        };
    }

    private function session(Response $response): ProviderSession
    {
        $data = $response->json();

        foreach (['did', 'handle', 'accessJwt', 'refreshJwt'] as $key) {
            if (! is_string($data[$key] ?? null) || $data[$key] === '') {
                throw ProviderException::unavailable();
            }
        }

        if (($data['active'] ?? true) === false) {
            throw ProviderException::accountUnavailable();
        }

        return new ProviderSession(
            $data['did'],
            $data['handle'],
            $data['accessJwt'],
            $data['refreshJwt'],
            $this->serviceUrl($data['didDoc'] ?? null),
        );
    }

    /**
     * O endereço do servidor do usuário vem de um documento externo: só aceitamos
     * hosts da própria Bluesky, para não permitir SSRF.
     */
    private function serviceUrl(mixed $didDoc): string
    {
        foreach ((array) ($didDoc['service'] ?? []) as $service) {
            if (! str_ends_with((string) ($service['id'] ?? ''), '#atproto_pds')) {
                continue;
            }

            $url = (string) ($service['serviceEndpoint'] ?? '');

            if (preg_match('#^https://([a-z0-9-]+\.)*(bsky\.social|bsky\.network)/?$#D', $url) !== 1) {
                throw ProviderException::accountUnavailable();
            }

            return rtrim($url, '/');
        }

        return self::ENTRYWAY;
    }
}
