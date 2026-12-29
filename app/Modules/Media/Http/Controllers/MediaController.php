<?php

namespace App\Modules\Media\Http\Controllers;

use App\Modules\Media\Http\Resources\MediaAssetResource;
use App\Modules\Media\Models\MediaAsset;
use App\Modules\Media\Services\MediaLibrary;
use App\Modules\Posts\Models\Post;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use App\Support\Http\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class MediaController
{
    public function __construct(private readonly TenantContext $tenant, private readonly MediaLibrary $library) {}

    public function index(Request $request): JsonResponse
    {
        $f = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:120'],
            'kind' => ['sometimes', Rule::in(['image', 'video'])],
            'folder_id' => ['sometimes', 'string'],
            'brand_id' => ['sometimes', 'string'],
            'tag' => ['sometimes', 'string', 'max:40'],
            'favorite' => ['sometimes', 'boolean'],
        ]);
        $search = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], (string) ($f['search'] ?? ''));

        $query = $this->query()
            ->when($search !== '', fn ($q) => $q->whereRaw("name like ? escape '!'", ["%{$search}%"]))
            ->when($f['kind'] ?? null, fn ($q, $v) => $q->where('kind', $v))
            ->when($f['brand_id'] ?? null, fn ($q, $v) => $q->where('brand_id', $v))
            ->when($f['tag'] ?? null, fn ($q, $v) => $q->whereJsonContains('tags', $v))
            ->when($request->boolean('favorite'), fn ($q) => $q->where('is_favorite', true))
            ->when($f['folder_id'] ?? null, fn ($q, $v) => $v === 'none' ? $q->whereNull('folder_id') : $q->where('folder_id', $v))
            ->orderByDesc('created_at')->orderByDesc('id');

        return Pagination::respond($query, $request, MediaAssetResource::class);
    }

    public function usage(): JsonResponse
    {
        return new JsonResponse(['data' => [
            'used_bytes' => (int) MediaAsset::sum('size'),
            'quota_bytes' => $this->library->quotaBytes(),
            'count' => MediaAsset::count(),
        ]]);
    }

    public function show(string $media): MediaAssetResource
    {
        return new MediaAssetResource($this->query()->findOrFail($media));
    }

    public function store(Request $request): JsonResponse
    {
        $maxKb = max(config('socialhub.media.max_image_mb'), config('socialhub.media.max_video_mb')) * 1024;

        $data = $request->validate([
            'file' => ['required', 'file', 'mimetypes:'.implode(',', array_keys(MediaLibrary::TYPES)), "max:{$maxKb}"],
        ] + $this->rules());

        $asset = $this->library->upload($request->file('file'), $data + ['uploaded_by' => $request->user()->id]);
        $this->audit($request, 'media.uploaded', $asset);

        return (new MediaAssetResource($asset))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $media): MediaAssetResource
    {
        $asset = $this->query()->findOrFail($media);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:190'],
            'is_favorite' => ['sometimes', 'boolean'],
        ] + $this->rules());

        if (array_key_exists('tags', $data)) {
            $data['tags'] = array_values($data['tags'] ?? []);
        }

        $asset->update($data);

        return new MediaAssetResource($asset);
    }

    public function destroy(Request $request, string $media): Response
    {
        $asset = $this->query()->findOrFail($media);

        if (Post::whereIn('status', Post::PENDING)->whereHas('media', fn ($q) => $q->whereKey($asset->id))->exists()) {
            throw new ApiException('media_in_use', 'Este arquivo está em uma publicação pendente.', 409);
        }

        $this->library->delete($asset);
        $this->audit($request, 'media.deleted', $asset);

        return response()->noContent();
    }

    private function query()
    {
        return MediaAsset::query()->where('workspace_id', $this->tenant->workspace()->id);
    }

    private function rules(): array
    {
        $workspace = $this->tenant->workspace()->id;

        return [
            'folder_id' => ['sometimes', 'nullable', 'string', Rule::exists('media_folders', 'id')->where('workspace_id', $workspace)],
            'brand_id' => ['sometimes', 'nullable', 'string', Rule::exists('brands', 'id')->where('workspace_id', $workspace)->whereNull('deleted_at')],
            'alt_text' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'tags' => ['sometimes', 'nullable', 'array', 'list', 'max:20'],
            'tags.*' => ['required', 'string', 'max:40', 'distinct:ignore_case'],
        ];
    }

    private function audit(Request $request, string $action, MediaAsset $asset): void
    {
        Audit::record($action, $request->user()->id, $asset->organization_id, $asset);
    }
}
