<?php

namespace App\Modules\Campaigns\Http\Controllers;

use App\Modules\Campaigns\Models\Creator;
use App\Modules\Campaigns\Services\Present;
use App\Modules\Campaigns\Services\Results;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class CreatorController
{
    public function __construct(private readonly TenantContext $tenant, private readonly Results $results) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', 'string']]);
        $search = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], (string) ($data['search'] ?? ''));

        $creators = $this->query()
            ->when($data['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($search !== '', fn ($q) => $q->whereRaw("name like ? escape '!'", ["%{$search}%"]))
            ->orderBy('name')->limit(500)->get();

        // Ranking simples: quem gerou mais receita primeiro.
        $rows = $creators->map(fn (Creator $c) => Present::model($c) + ['results' => $this->results->creator($c->id)]);

        return new JsonResponse(['data' => $rows->sortByDesc('results.revenue_cents')->values()]);
    }

    public function show(string $creator): JsonResponse
    {
        $model = $this->query()->findOrFail($creator);

        return new JsonResponse(['data' => Present::model($model) + ['results' => $this->results->creator($model->id)]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, creating: true);
        $model = Creator::create($data + [
            'workspace_id' => $this->tenant->workspace()->id,
            'email' => null, 'phone' => null, 'location' => null, 'niches' => [], 'handles' => [],
            'audience_size' => null, 'status' => 'active', 'commission_type' => 'none',
            'commission_value' => 0, 'notes' => null,
        ]);
        Audit::record('creator.created', $request->user()->id, $model->organization_id, $model);

        return new JsonResponse(['data' => Present::model($model)], 201);
    }

    public function update(Request $request, string $creator): JsonResponse
    {
        $model = $this->query()->findOrFail($creator);
        $model->update($this->validated($request, creating: false));
        Audit::record('creator.updated', $request->user()->id, $model->organization_id, $model);

        return new JsonResponse(['data' => Present::model($model)]);
    }

    public function destroy(Request $request, string $creator): Response
    {
        $model = $this->query()->findOrFail($creator);
        $model->delete();
        Audit::record('creator.deleted', $request->user()->id, $model->organization_id, $model);

        return response()->noContent();
    }

    private function query()
    {
        return Creator::query()->where('workspace_id', $this->tenant->workspace()->id);
    }

    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:190'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'location' => ['sometimes', 'nullable', 'string', 'max:120'],
            'niches' => ['sometimes', 'array', 'list', 'max:20'],
            'niches.*' => ['string', 'max:60'],
            'handles' => ['sometimes', 'array', 'list', 'max:20'],
            'handles.*.network' => ['required', 'string', 'max:30'],
            'handles.*.handle' => ['required', 'string', 'max:120'],
            'audience_size' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'status' => ['sometimes', Rule::in(['invited', 'active', 'paused'])],
            'commission_type' => ['sometimes', Rule::in(['none', 'percent', 'fixed'])],
            'commission_value' => ['sometimes', 'integer', 'min:0', 'max:'.($request->input('commission_type') === 'percent' ? 10000 : 100000000)],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);
    }
}
