<?php

namespace App\Modules\Developers\Http\Controllers;

use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Developers\Models\ApiKey;
use App\Modules\Developers\Services\OAuthGrants;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ApiKeyController
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function index(): JsonResponse
    {
        return new JsonResponse([
            'data' => ApiKey::query()->orderByDesc('id')->limit(100)->get()->map($this->present(...)),
            'scopes' => $this->grantable(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            // Ninguém cria uma chave com mais poder do que o próprio papel.
            'scopes' => ['required', 'array', 'list', 'min:1'],
            'scopes.*' => ['string', 'distinct', Rule::in($this->grantable())],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:730'],
        ]);

        if (array_intersect(['posts.schedule', 'posts.publish'], $data['scopes'])
            && ! app(PlanLimits::class)->feature(app(TenantContext::class)->organization()->id, 'api_publish')) {
            throw new ApiException('plan_feature_unavailable', 'No seu plano, o agente cria rascunhos e envia para aprovação. Agendar ou publicar pela API exige o plano Pro.', 422);
        }

        $token = ApiKey::PREFIX.Str::random(48);
        $key = ApiKey::create([
            'created_by' => $request->user()->id,
            'name' => $data['name'],
            'prefix' => substr($token, 0, 10),
            'token_hash' => hash('sha256', $token),
            'scopes' => $data['scopes'],
            'expires_at' => isset($data['expires_in_days']) ? now()->addDays((int) $data['expires_in_days']) : null,
            'last_used_at' => null,
            'revoked_at' => null,
        ]);
        Audit::record('api_key.created', $request->user()->id, $key->organization_id, $key);

        // Única vez em que o token completo aparece.
        return new JsonResponse(['data' => $this->present($key) + ['token' => $token]], 201);
    }

    public function destroy(Request $request, string $key): Response
    {
        $model = ApiKey::query()->findOrFail($key);
        $model->update(['revoked_at' => $model->revoked_at ?? now()]);
        app(OAuthGrants::class)->revokeTokens($model);
        Audit::record('api_key.revoked', $request->user()->id, $model->organization_id, $model);

        return response()->noContent();
    }

    /** @return list<string> */
    private function grantable(): array
    {
        $role = $this->tenant->membership()->role;

        return array_values(array_map(
            fn (Permission $p) => $p->value,
            array_filter(ApiKey::SCOPES, fn (Permission $p) => $role->can($p)),
        ));
    }

    private function present(ApiKey $key): array
    {
        return [
            'id' => $key->id,
            'name' => $key->name,
            'prefix' => $key->prefix,
            'scopes' => $key->scopes,
            'created_at' => $key->created_at->toIso8601ZuluString(),
            'last_used_at' => $key->last_used_at?->toIso8601ZuluString(),
            'expires_at' => $key->expires_at?->toIso8601ZuluString(),
            'revoked_at' => $key->revoked_at?->toIso8601ZuluString(),
        ];
    }
}
