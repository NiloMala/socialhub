<?php

namespace App\Modules\Social\Providers;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * YouTube Data API v3 (developers.google.com/youtube/v3): envio retomável de vídeo.
 * Usa o mesmo cliente OAuth do "Entrar com Google".
 */
class YouTubeProvider implements ConnectsByOAuth, ProvidesMetrics
{
    use PublishesOnce;

    public const BASE = 'https://www.googleapis.com/youtube/v3';

    public const UPLOAD = 'https://www.googleapis.com/upload/youtube/v3/videos';

    public const SCOPES = 'https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.readonly';

    public function key(): string
    {
        return 'youtube';
    }

    public function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function authorizeUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.youtube.redirect'),
            'response_type' => 'code',
            'scope' => self::SCOPES,
            // offline + consent: sempre volta um token de renovação.
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);
    }

    public function exchangeCode(#[\SensitiveParameter] string $code): ProviderSession
    {
        $data = $this->token(['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => config('services.youtube.redirect')]);
        $refresh = (string) ($data['refresh_token'] ?? '');
        $access = (string) ($data['access_token'] ?? '');

        if ($refresh === '' || $access === '') {
            throw ProviderException::authFailed();
        }

        return $this->channelSession($access, $refresh);
    }

    public function session(string $id, string $username, #[\SensitiveParameter] string $access, #[\SensitiveParameter] string $refresh): ProviderSession
    {
        return new ProviderSession($id, mb_substr($username, 0, 190), $access, $refresh, self::BASE);
    }

    public function connect(string $identifier, #[\SensitiveParameter] string $secret): ProviderSession
    {
        throw ProviderException::authFailed();
    }

    /** O Google não devolve um novo token de renovação: o atual continua valendo. */
    public function refresh(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): ProviderSession
    {
        $access = (string) ($this->token(['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken])['access_token'] ?? '')
            ?: throw ProviderException::authFailed();

        return $this->channelSession($access, $refreshToken);
    }

    public function profile(ProviderSession $session): array
    {
        try {
            $channel = $this->channel($session->accessToken);
        } catch (ProviderException) {
            return [];
        }

        $picture = (string) ($channel['snippet']['thumbnails']['medium']['url'] ?? '');

        return ['display_name' => $channel['snippet']['title'] ?? null, 'avatar_url' => $picture !== '' && strlen($picture) <= 2000 ? $picture : null];
    }

    public function profileUrl(string $username): string
    {
        return str_starts_with($username, '@') ? 'https://www.youtube.com/'.$username : 'https://www.youtube.com/';
    }

    public function revoke(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): void
    {
        $this->attempt(fn () => Http::timeout(20)->asForm()->post('https://oauth2.googleapis.com/revoke', ['token' => $refreshToken]));
    }

    public function publish(ProviderSession $session, string $recordKey, PublishContent $content): PublishResult
    {
        $key = "youtube-post:{$session->externalId}:{$recordKey}";

        if ($done = $this->published($key)) {
            return $done;
        }

        $video = $content->video ?? throw ProviderException::rejected(0);
        $size = Storage::disk($video['disk'])->size($video['path']);
        // Abrir a sessão de envio não cria vídeo: pode ser repetido.
        $start = $this->attempt(fn () => $this->http($session->accessToken)
            ->withHeaders(['X-Upload-Content-Length' => (string) $size, 'X-Upload-Content-Type' => $video['mime']])
            ->post(self::UPLOAD.'?uploadType=resumable&part=snippet,status', [
                'snippet' => ['title' => self::title($content->text), 'description' => str_replace(['<', '>'], '', $content->text)],
                'status' => ['privacyStatus' => 'public', 'selfDeclaredMadeForKids' => false],
            ]));
        $location = $start->header('Location');

        // O token só vai para o próprio Google.
        if (! str_starts_with($location, 'https://www.googleapis.com/') && ! str_starts_with($location, 'https://youtube.googleapis.com/')) {
            throw ProviderException::unavailable();
        }

        return $this->once($key, function () use ($session, $video, $location) {
            $id = (string) ($this->attempt(fn () => Http::timeout(480)->withToken($session->accessToken)
                // Em fluxo: o vídeo não passa inteiro pela memória.
                ->withBody(Storage::disk($video['disk'])->readStream($video['path']), $video['mime'])
                ->put($location), true)->json('id') ?: throw ProviderException::unconfirmed());

            return new PublishResult($id, 'https://www.youtube.com/watch?v='.$id);
        });
    }

    /** Primeira linha do texto, sem os caracteres que o YouTube recusa, em até 100. */
    public static function title(string $text): string
    {
        $line = trim(str_replace(['<', '>'], '', strtok(trim($text), "\n") ?: ''));

        return mb_substr($line !== '' ? $line : 'Vídeo', 0, 100);
    }

    public function accountMetrics(ProviderSession $session): array
    {
        $stats = $this->channel($session->accessToken)['statistics'] ?? [];

        return [
            'followers' => ($stats['hiddenSubscriberCount'] ?? false) ? null : $this->number($stats['subscriberCount'] ?? null),
            'following' => null,
            'posts_count' => $this->number($stats['videoCount'] ?? null),
        ];
    }

    public function postMetrics(ProviderSession $session, array $externalIds): array
    {
        $metrics = [];

        foreach (array_chunk(array_slice($externalIds, 0, 500), 50) as $ids) {
            $items = $this->attempt(fn () => $this->http($session->accessToken)
                ->get(self::BASE.'/videos', ['part' => 'statistics', 'id' => implode(',', $ids)]))->json('items') ?? [];

            foreach ($items as $item) {
                $metrics[(string) $item['id']] = [
                    'likes' => $this->number($item['statistics']['likeCount'] ?? null),
                    'replies' => $this->number($item['statistics']['commentCount'] ?? null),
                    'reposts' => null, 'quotes' => null, 'bookmarks' => null,
                ];
            }
        }

        return $metrics;
    }

    private function number(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private function channelSession(#[\SensitiveParameter] string $access, #[\SensitiveParameter] string $refresh): ProviderSession
    {
        $channel = $this->channel($access);

        return $this->session((string) $channel['id'], (string) ($channel['snippet']['customUrl'] ?? $channel['snippet']['title'] ?? $channel['id']), $access, $refresh);
    }

    private function channel(#[\SensitiveParameter] string $access): array
    {
        $items = $this->attempt(fn () => $this->http($access)->get(self::BASE.'/channels', ['part' => 'snippet,statistics', 'mine' => 'true']))->json('items');

        // Conta Google sem canal.
        return $items[0] ?? throw ProviderException::accountUnavailable();
    }

    private function token(array $data): array
    {
        $response = $this->attempt(fn () => Http::timeout(20)->asForm()->post('https://oauth2.googleapis.com/token', $data + [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
        ]));

        return (array) $response->json();
    }

    private function http(#[\SensitiveParameter] string $token): PendingRequest
    {
        return Http::timeout(30)->withToken($token);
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
            $response->status() === 401 || $response->json('error') === 'invalid_grant' => ProviderException::authFailed(),
            $response->status() === 429 => ProviderException::rateLimited(),
            $response->serverError() => $publishing ? ProviderException::unconfirmed() : ProviderException::unavailable(),
            default => ProviderException::rejected($response->status()),
        };
    }
}
