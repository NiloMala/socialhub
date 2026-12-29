<?php

namespace App\Modules\Social\Providers;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Telegram Bot API (https://core.telegram.org/bots/api). O cliente cria o bot no BotFather e o
 * torna administrador do canal ou grupo. O token vai no caminho da URL: nenhuma exceção do
 * cliente HTTP pode ser repassada nem registrada.
 */
class TelegramProvider implements SocialProvider
{
    private const API = 'https://api.telegram.org';

    private const TOKEN = '/^\d{5,20}:[A-Za-z0-9_-]{30,100}$/D';

    public function key(): string
    {
        return 'telegram';
    }

    public function connect(string $identifier, #[\SensitiveParameter] string $secret): ProviderSession
    {
        if (preg_match(self::TOKEN, $secret) !== 1) {
            throw $this->authFailed();
        }

        $chatRef = preg_match('/^-?\d+$/D', $identifier) === 1 ? $identifier : '@'.ltrim($identifier, '@');
        $bot = $this->call($secret, 'getMe');
        $chat = $this->call($secret, 'getChat', ['chat_id' => $chatRef]);

        if (! in_array($chat['type'] ?? '', ['channel', 'group', 'supergroup'], true)) {
            throw ProviderException::accountUnavailable();
        }

        $member = $this->call($secret, 'getChatMember', ['chat_id' => $chat['id'], 'user_id' => $bot['id'] ?? 0]);
        $status = $member['status'] ?? '';
        $canPost = $chat['type'] === 'channel'
            ? $status === 'administrator' && ($member['can_post_messages'] ?? false) === true
            : in_array($status, ['administrator', 'member'], true);

        if (! $canPost) {
            throw new ProviderException('provider_account_unavailable', 'O bot precisa ser administrador do canal, com permissão para publicar.', 422);
        }

        $chatId = (string) $chat['id'];

        return new ProviderSession(
            $chatId,
            mb_substr((string) ($chat['username'] ?? $chat['title'] ?? $chatId), 0, 190),
            $secret,
            $chatId.'|'.$secret,
            self::API,
        );
    }

    /** Não há sessão a renovar: confere de novo se o bot ainda pode publicar. */
    public function refresh(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): ProviderSession
    {
        [$chatId, $token] = array_pad(explode('|', $refreshToken, 2), 2, '');

        return $this->connect($chatId, $token);
    }

    public function profile(ProviderSession $session): array
    {
        try {
            $chat = $this->call($session->accessToken, 'getChat', ['chat_id' => $session->externalId]);
        } catch (ProviderException) {
            return [];
        }

        return ['display_name' => isset($chat['title']) ? mb_substr((string) $chat['title'], 0, 190) : null, 'avatar_url' => null];
    }

    /** O token pertence ao cliente; para revogar, ele usa o BotFather. */
    public function revoke(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): void {}

    public function profileUrl(string $username): string
    {
        return preg_match('/^[A-Za-z0-9_]{5,32}$/D', $username) === 1 ? 'https://t.me/'.$username : 'https://t.me';
    }

    public function publish(ProviderSession $session, string $recordKey, PublishContent $content): PublishResult
    {
        $key = 'telegram-post:'.$session->externalId.':'.$recordKey;

        if (is_array($done = Cache::get($key))) {
            return new PublishResult($done['id'], $done['url']);
        }

        // O Telegram não deduplica: uma tentativa sem resposta não pode ser repetida sozinha.
        if (! Cache::add($key, 'sending', now()->addHour())) {
            throw $this->unconfirmed();
        }

        try {
            $message = $this->deliver($session, $content);
        } catch (ProviderException $e) {
            if ($e->errorCode !== 'provider_unconfirmed') {
                Cache::forget($key); // recusa clara: nada foi publicado
            }

            throw $e;
        }

        $id = (int) ($message['message_id'] ?? 0);
        $username = $message['chat']['username'] ?? null;
        $result = new PublishResult(
            $session->externalId.':'.$id,
            $username ? "https://t.me/{$username}/{$id}" : 'https://t.me/c/'.preg_replace('/^-100/', '', $session->externalId)."/{$id}",
        );
        Cache::put($key, ['id' => $result->externalId, 'url' => $result->url], now()->addDays(7));

        return $result;
    }

    private function deliver(ProviderSession $session, PublishContent $content): array
    {
        $token = $session->accessToken;
        $chat = $session->externalId;
        $images = $content->images;

        if ($images === []) {
            return $this->call($token, 'sendMessage', ['chat_id' => $chat, 'text' => $content->text], sending: true);
        }

        if (count($images) === 1) {
            return $this->call($token, 'sendPhoto', array_filter(['chat_id' => $chat, 'caption' => $content->text]), ['photo' => $images[0]], true);
        }

        $media = [];
        $files = [];
        foreach ($images as $i => $image) {
            $files["file{$i}"] = $image;
            $media[] = ['type' => 'photo', 'media' => "attach://file{$i}"] + ($i === 0 && $content->text !== '' ? ['caption' => $content->text] : []);
        }

        // sendMediaGroup devolve uma lista; o link aponta para a primeira.
        return $this->call($token, 'sendMediaGroup', ['chat_id' => $chat, 'media' => json_encode($media, JSON_UNESCAPED_UNICODE)], $files, true)[0] ?? [];
    }

    /** @param array<string, array{contents: string, mime: string}> $files */
    private function call(#[\SensitiveParameter] string $token, string $method, array $params = [], array $files = [], bool $sending = false): array
    {
        $response = $this->send(function (PendingRequest $http) use ($token, $method, $params, $files) {
            foreach ($files as $name => $file) {
                $http->attach($name, $file['contents'], $name.($file['mime'] === 'image/gif' ? '.gif' : '.jpg'));
            }

            return $http->post("/bot{$token}/{$method}", $params);
        }, $sending);

        return (array) $response->json('result');
    }

    private function send(Closure $request, bool $sending): Response
    {
        $http = Http::baseUrl(self::API)->acceptJson()->connectTimeout(5)->timeout($sending ? 60 : 15)->withoutRedirecting();

        try {
            $response = $request($http);
        } catch (ConnectionException) {
            throw $sending ? $this->unconfirmed() : ProviderException::unavailable();
        }

        if ($response->successful() && $response->json('ok') === true) {
            return $response;
        }

        throw match (true) {
            $response->status() === 429 => ProviderException::rateLimited(),
            in_array($response->status(), [401, 404], true) => $this->authFailed(),
            in_array($response->status(), [400, 403], true) => new ProviderException('provider_account_unavailable', 'O Telegram recusou: confira o canal e se o bot é administrador.', 422),
            default => $sending ? $this->unconfirmed() : ProviderException::unavailable(),
        };
    }

    private function authFailed(): ProviderException
    {
        return new ProviderException('provider_auth_failed', 'O Telegram recusou o token do bot.', 422);
    }

    private function unconfirmed(): ProviderException
    {
        return new ProviderException('provider_unconfirmed', 'O Telegram não confirmou o envio. Confira o canal; para reenviar, aguarde 1 hora.', 502);
    }
}
