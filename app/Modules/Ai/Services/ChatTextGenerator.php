<?php

namespace App\Modules\Ai\Services;

/** Textos pelo formato chat/completions, comum a GPT, Gemini e Muse. */
class ChatTextGenerator implements TextGenerator
{
    public function __construct(private readonly ChatClient $client) {}

    public function configured(): bool
    {
        return $this->client->configured();
    }

    public function generate(string $system, string $prompt): TextResult
    {
        $model = (string) config("ai.{$this->client->provider}.model");
        // O Gemini não documenta este parâmetro no formato da OpenAI.
        $limit = $this->client->provider === 'gemini' ? [] : ['max_completion_tokens' => 16000];

        $reply = $this->client->post('chat/completions', $limit + [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $prompt],
            ],
            'response_format' => [
                'type' => 'json_schema',
                'json_schema' => ['name' => 'variants', 'schema' => Variants::SCHEMA, 'strict' => true],
            ],
        ]);

        $usage = [
            (int) ($reply['usage']['prompt_tokens'] ?? 0),
            (int) ($reply['usage']['completion_tokens'] ?? 0),
            (string) ($reply['model'] ?? $model),
        ];
        $choice = $reply['choices'][0] ?? [];

        if (filled($choice['message']['refusal'] ?? null)) {
            throw new AiException('ai_refused', 'O pedido foi recusado pelo serviço de IA. Reformule o texto.', 422, ...$usage);
        }

        $variants = ($choice['finish_reason'] ?? null) === 'stop' ? Variants::parse($choice['message']['content'] ?? null) : [];

        if ($variants === []) {
            throw new AiException('ai_failed', 'A resposta da IA veio incompleta. Tente de novo.', 502, ...$usage);
        }

        return new TextResult($variants, $usage[2], $usage[0], $usage[1]);
    }
}
