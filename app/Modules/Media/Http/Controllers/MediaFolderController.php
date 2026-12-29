<?php

namespace App\Modules\Media\Http\Controllers;

use App\Modules\Media\Models\MediaFolder;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class MediaFolderController
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function index(): JsonResponse
    {
        return new JsonResponse(['data' => $this->query()->orderBy('name')->get()->map($this->present(...))]);
    }

    public function store(Request $request): JsonResponse
    {
        $folder = MediaFolder::create($this->validated($request) + ['workspace_id' => $this->tenant->workspace()->id]);

        return new JsonResponse(['data' => $this->present($this->query()->findOrFail($folder->id))], 201);
    }

    public function update(Request $request, string $folder): JsonResponse
    {
        $model = $this->query()->findOrFail($folder);
        $model->update($this->validated($request, $model->id));

        return new JsonResponse(['data' => $this->present($model)]);
    }

    public function destroy(string $folder): Response
    {
        $this->query()->findOrFail($folder)->delete(); // a chave estrangeira devolve os arquivos à raiz

        return response()->noContent();
    }

    private function query()
    {
        return MediaFolder::query()->withCount('assets')->where('workspace_id', $this->tenant->workspace()->id);
    }

    private function validated(Request $request, ?string $ignore = null): array
    {
        return $request->validate(['name' => [
            'required', 'string', 'max:120',
            Rule::unique('media_folders', 'name')->where('workspace_id', $this->tenant->workspace()->id)->ignore($ignore),
        ]]);
    }

    private function present(MediaFolder $folder): array
    {
        return ['id' => $folder->id, 'name' => $folder->name, 'assets_count' => (int) $folder->assets_count];
    }
}
