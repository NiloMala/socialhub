<?php

namespace App\Modules\Brands\Http\Controllers;

use App\Modules\Brands\Models\Brand;
use App\Modules\Brands\Models\BrandKit;
use App\Modules\Media\Http\Resources\MediaAssetResource;
use App\Modules\Media\Models\MediaAsset;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BrandKitController
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function show(string $brand): JsonResponse
    {
        $model = $this->brand($brand);

        return $this->respond($model, $model->kit);
    }

    public function update(Request $request, string $brand): JsonResponse
    {
        $model = $this->brand($brand);
        $text = fn (int $max) => ['present', 'nullable', 'string', "max:{$max}"];
        $list = fn (int $max) => ['present', 'array', 'list', "max:{$max}"];

        $image = Rule::exists('media_assets', 'id')
            ->where('workspace_id', $this->tenant->workspace()->id)->where('kind', 'image');

        $data = $request->validate([
            // "sometimes": uma tela antiga, que não envia o campo, não apaga o número.
            'whatsapp_number' => ['sometimes', 'nullable', 'string', 'regex:/^\d{10,15}$/'],
            'logo_media_id' => ['sometimes', 'nullable', 'string', $image],
            'reference_media_ids' => ['sometimes', 'array', 'list', 'max:20'],
            'reference_media_ids.*' => ['string', 'distinct', $image],
            'institutional_description' => $text(4000),
            'target_audience' => $text(2000),
            'tone_of_voice' => $text(2000),
            'differentials' => $list(20),
            'differentials.*' => ['required', 'string', 'max:200'],
            'products' => $list(50),
            'products.*.name' => ['required', 'string', 'max:120'],
            'products.*.description' => ['nullable', 'string', 'max:1000'],
            'products.*.price' => ['nullable', 'string', 'max:20', 'regex:/^\s*(R\$\s?)?(\d{1,3}(\.\d{3})+|\d{1,7})(,\d{2})?\s*$/'],
            'colors' => $list(12),
            'colors.*.name' => ['nullable', 'string', 'max:40'],
            'colors.*.hex' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'fonts' => $list(6),
            'fonts.*.name' => ['required', 'string', 'max:80'],
            'fonts.*.usage' => ['nullable', Rule::in(['heading', 'body', 'accent'])],
            'recommended_words' => $list(100),
            'recommended_words.*' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'forbidden_words' => $list(100),
            'forbidden_words.*' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'approved_examples' => $list(20),
            'approved_examples.*.title' => ['nullable', 'string', 'max:120'],
            'approved_examples.*.content' => ['required', 'string', 'max:3000'],
        ]);

        // Garante que as chaves opcionais dos itens sempre existam na resposta.
        $shape = fn (array $items, array $keys) => array_map(
            fn (array $item) => array_replace(array_fill_keys($keys, null), $item),
            $items,
        );
        $data['products'] = $shape($data['products'] ?? [], ['name', 'description', 'price']);
        $data['colors'] = $shape($data['colors'] ?? [], ['name', 'hex']);
        $data['fonts'] = $shape($data['fonts'] ?? [], ['name', 'usage']);
        $data['approved_examples'] = $shape($data['approved_examples'] ?? [], ['title', 'content']);

        $kit = $model->kit()->firstOrNew([], ['logo_media_id' => null, 'reference_media_ids' => [], 'whatsapp_number' => null]);
        $kit->fill($data + array_fill_keys(BrandKit::LISTS, []))->save();
        $kit->touch(); // salvar sem mudanças também conta como salvo
        Audit::record('brand_kit.updated', $request->user()->id, $model->organization_id, $model);

        return $this->respond($model, $kit);
    }

    private function brand(string $id): Brand
    {
        return Brand::where('workspace_id', $this->tenant->workspace()->id)->findOrFail($id);
    }

    private function respond(Brand $brand, ?BrandKit $kit): JsonResponse
    {
        $data = ['brand_id' => $brand->id, 'whatsapp_number' => $kit?->whatsapp_number];

        foreach (BrandKit::TEXTS as $field) {
            $data[$field] = $kit?->{$field};
        }

        foreach (BrandKit::LISTS as $field) {
            $data[$field] = $kit?->{$field} ?? [];
        }

        $media = MediaAsset::where('workspace_id', $brand->workspace_id)
            ->whereKey(array_filter([$kit?->logo_media_id, ...($kit?->reference_media_ids ?? [])]))
            ->get()->keyBy('id');
        $present = fn (?string $id) => $id && $media->has($id) ? (new MediaAssetResource($media[$id]))->resolve() : null;

        $data['logo'] = $present($kit?->logo_media_id);
        $data['references'] = array_values(array_filter(array_map($present, $kit?->reference_media_ids ?? [])));
        $data['updated_at'] = $kit?->updated_at->toIso8601ZuluString();

        return new JsonResponse(['data' => $data]);
    }
}
