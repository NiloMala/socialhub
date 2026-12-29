<?php

namespace App\Modules\Ai\Services;

/** Formato de resposta pedido a qualquer provedor de texto. */
final class Variants
{
    public const SCHEMA = [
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

    public static function parse(?string $json): array
    {
        $data = json_decode((string) $json, true);
        $variants = [];

        foreach ((array) ($data['variants'] ?? []) as $variant) {
            if (is_string($variant['text'] ?? null) && trim($variant['text']) !== '') {
                $variants[] = [
                    'text' => trim($variant['text']),
                    'hashtags' => array_values(array_filter((array) ($variant['hashtags'] ?? []), 'is_string')),
                ];
            }
        }

        return $variants;
    }
}
