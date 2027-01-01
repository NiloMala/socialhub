<?php

namespace App\Modules\Ai\Services;

use App\Modules\Ai\Models\OrganizationAiKey;
use App\Modules\Tenancy\Support\TenantContext;

/**
 * Qual chave usar: a da organização ativa ou, sem ela, a da plataforma.
 * Lê o banco a cada chamada, sem guardar nada: um worker atende várias organizações.
 */
class AiKeys
{
    public const PROVIDERS = ['claude', 'muse', 'gpt', 'gemini'];

    private const PLATFORM = [
        'claude' => 'ai.api_key', 'muse' => 'ai.muse.api_key',
        'gpt' => 'ai.gpt.api_key', 'gemini' => 'ai.gemini.api_key',
    ];

    public function __construct(private readonly TenantContext $tenant) {}

    public function get(string $provider): ?string
    {
        return $this->own($provider)?->api_key ?: (config(self::PLATFORM[$provider]) ?: null);
    }

    public function isOwn(string $provider): bool
    {
        return $this->own($provider) !== null;
    }

    private function own(string $provider): ?OrganizationAiKey
    {
        if (! $this->tenant->has()) {
            return null;
        }

        return OrganizationAiKey::query()
            ->where('organization_id', $this->tenant->organization()->getKey())
            ->where('provider', $provider)->first();
    }
}
