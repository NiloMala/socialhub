<?php

namespace App\Modules\Posts\Http\Controllers;

use App\Modules\Posts\Models\ContentTemplate;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TemplateController
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function index(): JsonResponse
    {
        return new JsonResponse(['data' => $this->query()->orderBy('name')->limit(200)->get()->map($this->present(...))]);
    }

    public function store(Request $request): JsonResponse
    {
        $template = ContentTemplate::create($this->validated($request) + ['workspace_id' => $this->tenant->workspace()->id]);

        return new JsonResponse(['data' => $this->present($template)], 201);
    }

    public function update(Request $request, string $template): JsonResponse
    {
        $model = $this->query()->findOrFail($template);
        $model->update($this->validated($request));

        return new JsonResponse(['data' => $this->present($model)]);
    }

    public function destroy(string $template): Response
    {
        $this->query()->findOrFail($template)->delete();

        return response()->noContent();
    }

    private function query()
    {
        return ContentTemplate::query()->where('workspace_id', $this->tenant->workspace()->id);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'text' => ['required', 'string', 'max:5000'],
        ]);
    }

    private function present(ContentTemplate $template): array
    {
        return ['id' => $template->id, 'name' => $template->name, 'text' => $template->text];
    }
}
