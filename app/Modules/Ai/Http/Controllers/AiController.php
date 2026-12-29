<?php

namespace App\Modules\Ai\Http\Controllers;

use App\Modules\Ai\Http\Resources\AiGenerationResource;
use App\Modules\Ai\Models\AiGeneration;
use App\Modules\Ai\Services\Copywriter;
use App\Modules\Ai\Services\TextGenerator;
use App\Modules\Brands\Models\Brand;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Http\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AiController
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly Copywriter $copywriter,
    ) {}

    public function status(TextGenerator $generator): JsonResponse
    {
        return new JsonResponse(['data' => [
            'configured' => $generator->configured(),
            'kinds' => array_keys(Copywriter::KINDS),
            'usage' => $this->copywriter->usage($this->tenant->organization()),
        ]]);
    }

    public function index(Request $request)
    {
        $query = AiGeneration::query()
            ->where('workspace_id', $this->tenant->workspace()->id)
            ->where('status', 'succeeded')
            ->when($request->query('brand_id'), fn ($q, $id) => $q->where('brand_id', $id))
            ->orderByDesc('id');

        return Pagination::respond($query, $request, AiGenerationResource::class);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'brand_id' => ['required', 'string'],
            'kind' => ['required', Rule::in(array_keys(Copywriter::KINDS))],
            'brief' => ['required_unless:kind,translation,rewrite', 'nullable', 'string', 'max:4000'],
            'source_text' => ['required_if:kind,translation,rewrite', 'nullable', 'string', 'max:8000'],
            'language' => ['required_if:kind,translation', 'nullable', 'string', 'max:40'],
            'network' => ['nullable', 'string', 'max:30'],
            'variants' => ['nullable', 'integer', 'min:1', 'max:'.($request->input('kind') === 'ideas' ? 10 : 5)],
        ]);

        $brand = Brand::query()->where('workspace_id', $this->tenant->workspace()->id)->findOrFail($data['brand_id']);
        unset($data['brand_id']);
        $data['variants'] = (int) ($data['variants'] ?? 3);

        $generation = $this->copywriter->generate(
            $this->tenant->organization(), $brand, $request->user()->id, array_filter($data),
        );

        return new JsonResponse(['data' => (new AiGenerationResource($generation))->toArray($request)], 201);
    }
}
