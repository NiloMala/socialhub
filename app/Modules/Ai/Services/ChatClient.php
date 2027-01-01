<?php

namespace App\Modules\Ai\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Provedores com API no formato da OpenAI: GPT, Gemini e Muse.
 * Referências: https://developers.openai.com/api/docs, https://ai.google.dev/gemini-api/docs/openai
 * e https://dev.meta.ai/docs
 */
class ChatClient
{
    public function __construct(public readonly string $provider) {}

    public function configured(): bool
    {
        return filled(app(AiKeys::class)->get($this->provider));
    }

    /** @throws AiException */
    public function post(string $path, array $body): array
    {
        try {
            $response = Http::baseUrl((string) config("ai.{$this->provider}.base_url"))
                ->withToken((string) app(AiKeys::class)->get($this->provider))
                ->timeout((int) config('ai.timeout'))
                ->acceptJson()
                ->post($path, $body);
        } catch (ConnectionException) {
            throw new AiException('ai_failed', 'Não foi possível falar com o serviço de IA.');
        }

        if ($response->successful()) {
            return (array) $response->json();
        }

        // Só status e código de erro vão para o log: nada do pedido nem da chave.
        $code = (string) $response->json('error.code');
        Log::warning('IA: falha na chamada.', ['provider' => $this->provider, 'status' => $response->status(), 'code' => $code]);

        throw match (true) {
            $code === 'content_policy_violation' => new AiException('ai_refused', 'O pedido foi recusado pelo serviço de IA. Reformule o texto.', 422),
            in_array($response->status(), [401, 403], true) => new AiException('ai_not_configured', 'O serviço de IA não está configurado corretamente.', 503),
            $response->status() === 429 => new AiException('ai_busy', 'O serviço de IA está sobrecarregado. Tente de novo em instantes.', 503),
            default => new AiException('ai_failed', 'Não foi possível gerar agora.'),
        };
    }
}
