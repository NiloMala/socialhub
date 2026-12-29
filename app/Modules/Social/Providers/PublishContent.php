<?php

namespace App\Modules\Social\Providers;

final class PublishContent
{
    /** @param list<array{contents: string, mime: string, width: int, height: int, alt: string, url?: string}> $images */
    public function __construct(public readonly string $text, public readonly array $images = []) {}
}
