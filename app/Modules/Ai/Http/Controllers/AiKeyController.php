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

        $this->check($provider, $data['api_key']);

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

    /** Lista de modelos: confere a chave sem gastar nada do cliente. A do Muse só é conferida no primeiro uso. */
    private function check(string $provider, string $apiKey): void
    {
        $request = Http::timeout(15);
        [$company, $url, $refused] = match ($provider) {
            'claude' => ['A Anthropic', 'https://api.anthropic.com/v1/models', [401, 403]],
            'gpt' => ['A OpenAI', config('ai.gpt.base_url').'/models', [401, 403]],
            // O Google responde 400 para chave inválida.
            'gemini' => ['O Google', config('ai.gemini.base_url').'/models', [400, 401, 403]],
            default => [null, null, []],
        };

        if ($url === null) {
            return;
        }

        $request = $provider === 'claude'
            ? $request->withHeaders(['x-api-key' => $apiKey, 'anthropic-version' => '2023-06-01'])
            : $request->withToken($apiKey);

        try {
            $response = $request->get($url);
        } catch (ConnectionException) {
            throw new ApiException('ai_key_unchecked', 'Não foi possível conferir a chave agora. Tente de novo.', 503);
        }

        if (in_array($response->status(), $refused, true)) {
            throw new ApiException('invalid_ai_key', "{$company} recusou esta chave. Confira se copiou inteira.", 422);
        }

        if (! $response->successful()) {
            throw new ApiException('ai_key_unchecked', 'Não foi possível conferir a chave agora. Tente de novo.', 503);
        }
    }
}
