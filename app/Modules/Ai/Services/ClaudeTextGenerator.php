<?php

namespace App\Modules\Ai\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\OverloadedException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use Anthropic\Core\Exceptions\RateLimitException;
use Illuminate\Support\Facades\Log;
use Psr\Http\Client\ClientInterface;

class ClaudeTextGenerator implements TextGenerator
{
    private const SCHEMA = [
        'type' => 'object',
        'properties' => [
            'variants' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'text' => ['type' => 'string'],
                        'hashtags' => ['type' => 'array', 'items' => ['type' => 'string']],
                    ],
                    'required' => ['text', 'hashtags'],
                    'additionalProperties' => false,
                ],
            ],
        ],
        'required' => ['variants'],
        'additionalProperties' => false,
    ];

    /** $transporter só é usado nos testes. */
    public function __construct(private readonly ?ClientInterface $transporter = null) {}

    public function configured(): bool
    {
        return filled(config('ai.api_key'));
    }

    public function generate(string $system, string $prompt): TextResult
    {
        $options = $this->transporter
            ? ['transporter' => $this->transporter, 'maxRetries' => 0]
            : ['timeout' => (float) config('ai.timeout'), 'maxRetries' => 1];

        try {
            $client = new Client(apiKey: (string) config('ai.api_key'), requestOptions: $options);
            $message = $client->beta->messages->create(
                maxTokens: 16000,
                model: (string) config('ai.model'),
                system: $system,
                messages: [['role' => 'user', 'content' => $prompt]],
                outputConfig: [
                    'effort' => config('ai.effort'),
                    'format' => ['type' => 'json_schema', 'schema' => self::SCHEMA],
                ],
                // Se o modelo recusar, a própria API tenta um modelo alternativo.
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (AuthenticationException|PermissionDeniedException $e) {
            Log::error('IA: credencial recusada.', ['type' => $e::class]);
            throw new AiException('ai_not_configured', 'O serviço de IA não está configurado corretamente.', 503);
        } catch (RateLimitException|OverloadedException) {
            throw new AiException('ai_busy', 'O serviço de IA está sobrecarregado. Tente de novo em instantes.', 503);
        } catch (APIException $e) {
            Log::warning('IA: falha na chamada.', ['type' => $e::class]);
            throw new AiException('ai_failed', 'Não foi possível gerar o texto agora.');
        }

        $usage = [$message->usage->inputTokens, $message->usage->outputTokens, (string) $message->model];
        $stop = (string) $message->stopReason;

        if ($stop === 'refusal') {
            throw new AiException('ai_refused', 'O pedido foi recusado pelo serviço de IA. Reformule o texto.', 422, ...$usage);
        }

        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }

        $data = $stop === 'end_turn' ? json_decode($text, true) : null;
        $variants = [];
        foreach ((array) ($data['variants'] ?? []) as $variant) {
            if (is_string($variant['text'] ?? null) && trim($variant['text']) !== '') {
                $variants[] = [
                    'text' => trim($variant['text']),
                    'hashtags' => array_values(array_filter((array) ($variant['hashtags'] ?? []), 'is_string')),
                ];
            }
        }

        if ($variants === []) {
            throw new AiException('ai_failed', 'A resposta da IA veio incompleta. Tente de novo.', 502, ...$usage);
        }

        return new TextResult($variants, $usage[2], $usage[0], $usage[1]);
    }
}
