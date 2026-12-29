<?php

namespace App\Modules\Social\Providers;

final class PublishResult
{
    public function __construct(public readonly string $externalId, public readonly string $url) {}
}
