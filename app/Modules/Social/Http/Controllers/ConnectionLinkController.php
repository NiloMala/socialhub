<?php

namespace App\Modules\Social\Http\Controllers;

use App\Modules\Brands\Models\Brand;
use App\Modules\Social\Models\ConnectionLink;
use App\Modules\Social\Services\ConnectionLinks;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Links de conexão do cliente: quem gera e revoga. */
class ConnectionLinkController
{
    private const HOURS = ['24h' => 24, '7d' => 168, '30d' => 720];

    public function __construct(private readonly TenantContext $tenant, private readonly ConnectionLinks $links) {}

    public function index(): JsonResponse
    {
        $items = $this->query()->with('events')->latest()->latest('id')->limit(50)->get();
        $brands = Brand::withTrashed()->whereKey($items->pluck('brand_id')->filter())->pluck('name', 'id');

        return new JsonResponse([
            'data' => $items->map(fn ($link) => $this->present($link, $brands[$link->brand_id] ?? null))->all(),
            'networks' => collect(ConnectionLinks::NETWORKS)->map(fn ($name, $key) => [
                'key' => $key, 'name' => $name, 'status' => $this->links->status($key),
            ])->values()->all(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $workspace = $this->tenant->workspace()->id;
        $data = $request->validate([
            'brand_id' => ['sometimes', 'nullable', 'string', Rule::exists('brands', 'id')
                ->where('workspace_id', $workspace)->whereNull('deleted_at')],
            'providers' => ['sometimes', 'array', 'min:1'],
            'providers.*' => ['string', 'distinct', Rule::in(array_keys(ConnectionLinks::NETWORKS))],
            'expires_in' => ['sometimes', Rule::in(array_keys(self::HOURS))],
            'single_use' => ['sometimes', 'boolean'],
        ]);

        $providers = $data['providers'] ?? array_keys(ConnectionLinks::NETWORKS);

        if (! array_filter($providers, fn ($p) => $this->links->status($p) === 'available')) {
            throw new ApiException('no_network_available', 'Nenhuma das redes escolhidas pode ser conectada por link agora.', 422);
        }

        [$link, $token] = $this->links->create([
            'workspace_id' => $workspace,
            'brand_id' => $data['brand_id'] ?? null,
            'created_by' => $request->user()->id,
            'providers' => array_values($providers),
            'single_use' => $data['single_use'] ?? false,
            'expires_at' => now()->addHours(self::HOURS[$data['expires_in'] ?? '7d']),
        ]);
        Audit::record('connection_link.created', $request->user()->id, $link->organization_id, $link);

        $url = url('/conectar/'.$token);
        $brand = $link->brand_id ? Brand::find($link->brand_id)?->name : null;

        return new JsonResponse(['data' => $this->present($link, $brand) + [
            'url' => $url,
            'message' => 'Oi! Para conectarmos suas redes sociais, toque neste link e autorize cada uma. '
                ."Você não precisa passar sua senha para ninguém: a autorização é feita no site de cada rede.\n".$url,
        ]], 201);
    }

    public function destroy(Request $request, string $link): Response
    {
        $model = $this->query()->findOrFail($link);

        if (! $model->revoked_at) {
            $model->update(['revoked_at' => now()]);
            Audit::record('connection_link.revoked', $request->user()->id, $model->organization_id, $model);
        }

        return response()->noContent();
    }

    private function query()
    {
        return ConnectionLink::query()->where('workspace_id', $this->tenant->workspace()->id);
    }

    private function present(ConnectionLink $link, ?string $brand): array
    {
        $state = $this->links->state($link);

        return [
            'id' => $link->id,
            'brand' => $link->brand_id ? ['id' => $link->brand_id, 'name' => $brand] : null,
            'providers' => $link->providers,
            'status' => $state === 'ok' ? 'active' : $state,
            'single_use' => $link->single_use,
            'expires_at' => $link->expires_at->toIso8601String(),
            'created_at' => $link->created_at->toIso8601String(),
            'opened_at' => $link->opened_at?->toIso8601String(),
            'connected_count' => $link->events->where('type', '!=', 'opened')
                ->unique(fn ($e) => $e->provider.':'.$e->username)->count(),
            'events' => $link->events->map(fn ($e) => [
                'type' => $e->type, 'provider' => $e->provider, 'username' => $e->username,
                'at' => $e->created_at->toIso8601String(),
            ])->values()->all(),
        ];
    }
}
