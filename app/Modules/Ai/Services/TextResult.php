<?php

namespace App\Modules\Ai\Services;

final class TextResult
{
    /** @param list<array{text: string, hashtags: list<string>}> $variants */
    public function __construct(
        public readonly array $variants,
        public readonly string $model,
        public readonly int $inputTokens,
        public readonly int $outputTokens,
    ) {}
}
