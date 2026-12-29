<?php

namespace App\Modules\Social\Providers;

/** Redes que expõem métricas. Valor ausente é null, nunca zero. */
interface ProvidesMetrics
{
    /** @return array{followers: ?int, following: ?int, posts_count: ?int} */
    public function accountMetrics(ProviderSession $session): array;

    /**
     * @param  list<string>  $externalIds
     * @return array<string, array<string, ?int>> por id externo; posts removidos não vêm
     */
    public function postMetrics(ProviderSession $session, array $externalIds): array;
}
