<?php

namespace App\Modules\Social\Providers;

final class PublishContent
{
    /**
     * @param  list<array{contents: string, mime: string, width: int, height: int, alt: string, url?: string}>  $images
     * @param  ?array{disk: string, path: string, mime: string, url?: string}  $video
     */
    public function __construct(
        public readonly string $text,
        public readonly array $images = [],
        public readonly ?array $video = null,
        public readonly string $format = 'feed',
        public readonly ?string $board = null,
    ) {}
}
