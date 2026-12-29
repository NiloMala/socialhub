<?php

namespace App\Modules\Social\Providers;

final class ProviderSession
{
    public function __construct(
        public readonly string $externalId,
        public readonly string $username,
        #[\SensitiveParameter] public readonly string $accessToken,
        #[\SensitiveParameter] public readonly string $refreshToken,
        public readonly string $serviceUrl,
    ) {}
}
