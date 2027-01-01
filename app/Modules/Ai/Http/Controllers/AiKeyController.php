<?php

namespace App\Modules\Ai\Http\Controllers;

use App\Modules\Ai\Models\OrganizationAiKey;
use App\Modules\Ai\Services\AiKeys;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;

/** A chave de IA que o próprio cliente paga. Só pelo painel; chave de API não chega aqui. */
class AiKeyController
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function index(): JsonResponse
    {
        $keys = OrganizationAiKey::query()->get()->keyBy('provider');

        return new JsonResponse(['data' => array_map(fn (string $provider) => [
            'provider' => $provider,
            'connected' => $keys->has($provider),
            'hint' => $keys->get($provider)?->hint,
            'updated_at' => $keys->get($provider)?->updated_at->toIso8601ZuluString(),
        ], AiKeys::PROVIDERS)]);
    }

    public function update(Request $request, string $provider): JsonResponse
    {
        $data = $request->validate(['api_key' => ['required', 'string', 'min:16', 'max:300', 'regex:/^[!-~]+$/']]);

        if ($provider === 'claude') {
            $this->checkClaude($data['api_key']);
        }

        $key = OrganizationAiKey::query()->where('provider', $provider)->first()
            ?? new OrganizationAiKey(['provider' => $provider]);
        $key->fill(['api_key' => $data['api_key'], 'hint' => substr($data['api_key'], -4), 'created_by' => $request->user()->id])->save();

        Audit::record('ai_key.saved', $request->user()->id, $this->tenant->organization()->getKey(), $key, ['provider' => $provider]);

        return $this->index();
    }

    public function destroy(Request $request, string $provider): Response
    {
        $key = OrganizationAiKey::query()->where('provider', $provider)->first();

        if ($key) {
            $key->delete();
            Audit::record('ai_key.removed', $request->user()->id, $this->tenant->organization()->getKey(), $key, ['provider' => $provider]);
        }

        return response()->noContent();
    }

    /** Lista de modelos: confere a chave sem gastar nada do cliente. */
    private function checkClaude(string $apiKey): void
    {
        try {
            $response = Http::withHeaders(['x-api-key' => $apiKey, 'anthropic-version' => '2023-06-01'])
                ->timeout(15)->get('https://api.anthropic.com/v1/models', ['limit' => 1]);
        } catch (ConnectionException) {
            throw new ApiException('ai_key_unchecked', 'Não foi possível conferir a chave agora. Tente de novo.', 503);
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw new ApiException('invalid_ai_key', 'A Anthropic recusou esta chave. Confira se copiou inteira.', 422);
        }

        if (! $response->successful()) {
            throw new ApiException('ai_key_unchecked', 'Não foi possível conferir a chave agora. Tente de novo.', 503);
        }
    }
}
