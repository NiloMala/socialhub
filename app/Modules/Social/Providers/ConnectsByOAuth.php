<?php

namespace App\Modules\Social\Providers;

/** Redes em que a pessoa autoriza no site da própria rede e volta com um código. */
interface ConnectsByOAuth extends SocialProvider
{
    public function configured(): bool;

    public function authorizeUrl(string $state): string;

    /** Troca o código pelo token e identifica a conta. */
    public function exchangeCode(string $code): ProviderSession;
}
