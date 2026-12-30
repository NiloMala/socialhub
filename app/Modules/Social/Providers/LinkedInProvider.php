<?php

namespace App\Modules\Social\Providers;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Perfil pessoal, com "Share on LinkedIn" e "Sign In with LinkedIn using OpenID Connect".
 * Posts API e Images API (learn.microsoft.com/linkedin/marketing/community-management/shares).
 * Sem token de renovação para este produto: a conexão vale 60 dias.
 */
class LinkedInProvider implements ConnectsByOAuth
{
    use PublishesOnce;

    public const BASE = 'https://api.linkedin.com';

    public const SCOPES = 'openid profile w_member_social';

    public function key(): string
    {
        return 'linkedin';
    }

    public function configured(): bool
    {
        return filled(config('services.linkedin.client_id')) && filled(config('services.linkedin.client_secret'));
    }

    public function authorizeUrl(string $state): string
    {
        return 'https://www.linkedin.com/oauth/v2/authorization?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.linkedin.client_id'),
            'redirect_uri' => config('services.linkedin.redirect'),
            'state' => $state,
            'scope' => self::SCOPES,
        ], encoding_type: PHP_QUERY_RFC3986);
    }

    /** Troca o código do login pelo token e identifica o membro. */
    public function exchangeCode(#[\SensitiveParameter] string $code): ProviderSession
    {
        $response = $this->attempt(fn () => Http::timeout(20)->asForm()->post('https://www.linkedin.com/oauth/v2/accessToken', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => config('services.linkedin.client_id'),
            'client_secret' => config('services.linkedin.client_secret'),
            'redirect_uri' => config('services.linkedin.redirect'),
        ]), false);
        $token = (string) $response->json('access_token') ?: throw ProviderException::authFailed();
        $user = $this->userInfo($token);

        return $this->session((string) $user['sub'], (string) ($user['name'] ?? $user['sub']), $token);
    }

    public function session(string $id, string $username, #[\SensitiveParameter] string $token): ProviderSession
    {
        // O "refresh" guarda o próprio token: serve para conferir se ele ainda vale.
        return new ProviderSession($id, mb_substr($username, 0, 190), $token, $token, self::BASE);
    }

    public function connect(string $identifier, #[\SensitiveParameter] string $secret): ProviderSession
    {
        throw ProviderException::authFailed();
    }

    public function refresh(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): ProviderSession
    {
        $user = $this->userInfo($refreshToken);

        return $this->session((string) $user['sub'], (string) ($user['name'] ?? $user['sub']), $refreshToken);
    }

    public function profile(ProviderSession $session): array
    {
        try {
            $user = $this->userInfo($session->accessToken);
        } catch (ProviderException) {
            return [];
        }

        $picture = (string) ($user['picture'] ?? '');

        return ['display_name' => $user['name'] ?? null, 'avatar_url' => $picture !== '' && strlen($picture) <= 2000 ? $picture : null];
    }

    /** O LinkedIn não informa o endereço do perfil neste produto. */
    public function profileUrl(string $username): string
    {
        return 'https://www.linkedin.com/feed/';
    }

    public function revoke(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): void {}

    public function publish(ProviderSession $session, string $recordKey, PublishContent $content): PublishResult
    {
        $key = "linkedin-post:{$session->externalId}:{$recordKey}";

        if ($done = $this->published($key)) {
            return $done;
        }

        $author = 'urn:li:person:'.$session->externalId;
        // Enviar as imagens não publica nada: pode ser repetido.
        $images = array_map(fn (array $image) => ['id' => $this->upload($session, $author, $image), 'altText' => mb_substr($image['alt'], 0, 120)], $content->images);

        return $this->once($key, function () use ($session, $content, $author, $images) {
            $response = $this->attempt(fn () => $this->http($session->accessToken)->post(self::BASE.'/rest/posts', array_filter([
                'author' => $author,
                'commentary' => self::escape($content->text),
                'visibility' => 'PUBLIC',
                'distribution' => ['feedDistribution' => 'MAIN_FEED', 'targetEntities' => [], 'thirdPartyDistributionChannels' => []],
                'content' => match (true) {
                    $images === [] => null,
                    count($images) === 1 => ['media' => $images[0]],
                    default => ['multiImage' => ['images' => $images]],
                },
                'lifecycleState' => 'PUBLISHED',
                'isReshareDisabledByAuthor' => false,
            ], fn ($value) => $value !== null)), true);
            $id = $response->header('x-restli-id') ?: throw ProviderException::unconfirmed();

            return new PublishResult($id, 'https://www.linkedin.com/feed/update/'.$id.'/');
        });
    }

    /** O campo commentary usa o "little text format": caracteres reservados levam barra, menos o # das hashtags. */
    public static function escape(string $text): string
    {
        return preg_replace('/[\\\\|{}@\[\]()<>*_~]|#(?![\p{L}\p{N}])/u', '\\\\$0', $text);
    }

    private function upload(ProviderSession $session, string $author, array $image): string
    {
        $data = $this->attempt(fn () => $this->http($session->accessToken)
            ->post(self::BASE.'/rest/images?action=initializeUpload', ['initializeUploadRequest' => ['owner' => $author]]), false)->json('value');
        $url = (string) ($data['uploadUrl'] ?? '');
        $urn = (string) ($data['image'] ?? '');

        // O token só vai para um endereço do próprio LinkedIn.
        if ($urn === '' || ! preg_match('#^https://[a-z0-9.-]+\.linkedin\.com/#i', $url)) {
            throw ProviderException::unavailable();
        }

        $this->attempt(fn () => Http::timeout(60)->withToken($session->accessToken)
            ->withBody($image['contents'], $image['mime'])->put($url), false);

        return $urn;
    }

    private function userInfo(#[\SensitiveParameter] string $token): array
    {
        $data = (array) $this->attempt(fn () => Http::timeout(20)->withToken($token)->get(self::BASE.'/v2/userinfo'), false)->json();

        return isset($data['sub']) ? $data : throw ProviderException::authFailed();
    }

    private function http(#[\SensitiveParameter] string $token): PendingRequest
    {
        return Http::timeout(30)->withToken($token)->withHeaders([
            'X-Restli-Protocol-Version' => '2.0.0',
            'Linkedin-Version' => config('services.linkedin.version'),
        ]);
    }

    /** @param Closure(): Response $send */
    private function attempt(Closure $send, bool $publishing): Response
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
            default => ProviderException::rejected($response->status()),
        };
    }
}
