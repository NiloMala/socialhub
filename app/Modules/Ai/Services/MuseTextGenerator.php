<?php

namespace App\Modules\Ai\Services;

class MuseTextGenerator implements TextGenerator
{
    public function __construct(private readonly MuseClient $client) {}

    public function configured(): bool
    {
        return $this->client->configured();
    }

    public function generate(string $system, string $prompt): TextResult
    {
        $reply = $this->client->post('chat/completions', [
            'model' => config('ai.muse.model'),
            'max_completion_tokens' => 16000,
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
            (string) ($reply['model'] ?? config('ai.muse.model')),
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
