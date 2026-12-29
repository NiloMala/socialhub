<?php

namespace App\Modules\Social\Providers;

/** Contrato de uma rede. */
interface SocialProvider
{
    public function key(): string;

    public function connect(string $identifier, #[\SensitiveParameter] string $secret): ProviderSession;

    /** Lança provider_auth_failed quando a sessão não pode mais ser renovada. */
    public function refresh(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): ProviderSession;

    /** @return array{display_name: ?string, avatar_url: ?string} Vazio se indisponível. */
    public function profile(ProviderSession $session): array;

    public function revoke(#[\SensitiveParameter] string $refreshToken, string $serviceUrl): void;

    public function profileUrl(string $username): string;

    /**
     * Publica com uma chave escolhida por nós. Se ela já existir, devolve o que
     * foi publicado antes, sem duplicar.
     */
    public function publish(ProviderSession $session, string $recordKey, PublishContent $content): PublishResult;
}
