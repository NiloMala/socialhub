<?php

namespace App\Modules\Brands\Http\Controllers;

use App\Modules\Brands\Http\Resources\BrandResource;
use App\Modules\Brands\Models\Brand;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class BrandController
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['search' => ['sometimes', 'nullable', 'string', 'max:120']]);

        // "!" como escape funciona igual em SQLite e MariaDB.
        $search = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], (string) $request->query('search'));

        $query = $this->query()
            ->when($search !== '', fn ($q) => $q->whereRaw("name like ? escape '!'", ["%{$search}%"]))
            ->orderBy('name');

        return Pagination::respond($query, $request, BrandResource::class);
    }

    public function show(string $brand): BrandResource
    {
        return new BrandResource($this->query()->findOrFail($brand));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(creating: true));

        $brand = Brand::create($data + [
            'workspace_id' => $this->tenant->workspace()->id,
            'description' => null,
            'website' => null,
        ]);
        $this->audit($request, 'brand.created', $brand);

        return (new BrandResource($brand))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $brand): BrandResource
    {
        $model = $this->query()->findOrFail($brand);
        $model->update($request->validate($this->rules(creating: false, ignoreId: $model->id)));
        $this->audit($request, 'brand.updated', $model);

        return new BrandResource($model);
    }

    public function destroy(Request $request, string $brand): Response
    {
        $model = $this->query()->findOrFail($brand);
        SocialAccount::where('brand_id', $model->id)->update(['brand_id' => null]);
        $model->delete();
        $this->audit($request, 'brand.deleted', $model);

        return response()->noContent();
    }

    private function query()
    {
        return Brand::query()->where('workspace_id', $this->tenant->workspace()->id);
    }

    private function rules(bool $creating, ?string $ignoreId = null): array
    {
        return [
            'name' => [
                ...($creating ? [] : ['sometimes']), 'required', 'string', 'min:2', 'max:120',
                Rule::unique('brands', 'name')
                    ->where('workspace_id', $this->tenant->workspace()->id)
                    ->whereNull('deleted_at')
                    ->ignore($ignoreId),
            ],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'website' => ['sometimes', 'nullable', 'string', 'max:255', 'url:http,https'],
        ];
    }

    private function audit(Request $request, string $action, Brand $brand): void
    {
        Audit::record($action, $request->user()->id, $brand->organization_id, $brand);
    }
}
