<?php

namespace App\Modules\Ai\Http\Controllers;

use App\Modules\Ai\Http\Resources\AiGenerationResource;
use App\Modules\Ai\Models\AiGeneration;
use App\Modules\Ai\Services\AiKeys;
use App\Modules\Ai\Services\Copywriter;
use App\Modules\Ai\Services\ImageStudio;
use App\Modules\Ai\Services\MuseClient;
use App\Modules\Brands\Models\Brand;
use App\Modules\Media\Http\Resources\MediaAssetResource;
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

    public function status(MuseClient $muse): JsonResponse
    {
        $providers = collect($this->copywriter->providers())
            ->map(fn ($generator, $id) => [
                'id' => $id, 'configured' => $generator->configured(), 'own_key' => app(AiKeys::class)->isOwn($id),
            ])->values();

        return new JsonResponse(['data' => [
            'configured' => $providers->contains('configured', true),
            'providers' => $providers,
            'images' => ['configured' => $muse->configured(), 'formats' => array_keys(ImageStudio::FORMATS)],
            'kinds' => array_keys(Copywriter::KINDS),
            'usage' => $this->copywriter->usage($this->tenant->organization()),
        ]]);
    }

    public function index(Request $request)
    {
        $query = AiGeneration::query()
            ->where('workspace_id', $this->tenant->workspace()->id)
            ->where('status', 'succeeded')
            ->where('kind', '!=', 'image')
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
            'provider' => ['nullable', Rule::in(['claude', 'muse'])],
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

    public function image(Request $request, ImageStudio $studio): JsonResponse
    {
        $data = $request->validate([
            'brand_id' => ['required', 'string'],
            'prompt' => ['required', 'string', 'max:2000'],
            'format' => ['required', Rule::in(array_keys(ImageStudio::FORMATS))],
        ]);

        $brand = Brand::query()->where('workspace_id', $this->tenant->workspace()->id)->findOrFail($data['brand_id']);
        unset($data['brand_id']);

        [$generation, $asset] = $studio->generate($this->tenant->organization(), $brand, $request->user()->id, $data);

        return new JsonResponse(['data' => [
            'id' => $generation->id,
            'media' => (new MediaAssetResource($asset))->toArray($request),
        ]], 201);
    }
}
