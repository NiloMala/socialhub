<?php

namespace App\Modules\Ai\Services;

use App\Modules\Ai\Models\AiGeneration;
use App\Modules\Brands\Models\Brand;
use App\Modules\Brands\Models\BrandKit;
use App\Modules\Media\Models\MediaAsset;
use App\Modules\Media\Services\MediaLibrary;
use App\Modules\Tenancy\Models\Organization;
use App\Support\Http\ApiException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Throwable;

/** Gera uma imagem com o Muse Image e a guarda na biblioteca de mídia. */
class ImageStudio
{
    /** Tamanhos em pixels aceitos pelo modelo. */
    public const FORMATS = [
        'square' => '1024x1024',
        'portrait' => '1024x1280',
        'story' => '1088x1920',
        'landscape' => '1536x864',
    ];

    public function __construct(
        private readonly MuseClient $client,
        private readonly Copywriter $copywriter,
        private readonly MediaLibrary $library,
    ) {}

    /** @return array{0: AiGeneration, 1: MediaAsset} */
    public function generate(Organization $organization, Brand $brand, string $userId, array $input): array
    {
        if (! $this->client->configured()) {
            throw new ApiException('ai_not_configured', 'A geração de imagens ainda não foi configurada.', 503);
        }

        $own = app(AiKeys::class)->isOwn('muse');
        $generation = $this->copywriter->reserve($organization, $brand, $userId, $input + ['kind' => 'image'], $own);
        $model = (string) config('ai.muse.image_model');
        $cost = 0;
        set_time_limit((int) config('ai.timeout') + 60);

        try {
            $reply = $this->client->post('images/generations', [
                'model' => $model,
                'prompt' => $this->prompt($brand, $input['prompt']),
                'size' => self::FORMATS[$input['format']],
                'n' => 1,
                'output_format' => 'jpeg',
                'response_format' => 'b64_json',
                'safety_identifier' => hash('sha256', $userId),
            ]);
            $cost = $own ? 0 : (int) config('ai.muse.image_cost_usd_micros');

            $bytes = base64_decode((string) ($reply['data'][0]['b64_json'] ?? ''), true);

            if ($bytes === false || $bytes === '') {
                throw new AiException('ai_failed', 'A resposta da IA veio sem imagem. Tente de novo.');
            }

            $asset = $this->store($bytes, $brand, $userId, $input['prompt']);
        } catch (Throwable $e) {
            $code = $e instanceof AiException || $e instanceof ApiException ? $e->errorCode : 'ai_failed';
            $generation->update(['status' => 'failed', 'error_code' => $code, 'model' => $model, 'cost_usd_micros' => $cost]);

            throw $e instanceof AiException ? new ApiException($e->errorCode, $e->getMessage(), $e->status) : $e;
        }

        $generation->update([
            'status' => 'succeeded',
            'output' => ['media_id' => $asset->id],
            'model' => $model,
            'cost_usd_micros' => $cost,
        ]);

        return [$generation, $asset];
    }

    private function store(string $bytes, Brand $brand, string $userId, string $prompt): MediaAsset
    {
        $path = tempnam(sys_get_temp_dir(), 'ia');
        file_put_contents($path, $bytes);

        try {
            return $this->library->upload(
                new UploadedFile($path, Str::limit('IA - '.$prompt, 80, '').'.jpg', null, null, true),
                ['uploaded_by' => $userId, 'brand_id' => $brand->id, 'tags' => ['ia']],
            );
        } finally {
            @unlink($path);
        }
    }

    private function prompt(Brand $brand, string $request): string
    {
        $kit = BrandKit::query()->where('brand_id', $brand->id)->first();
        $colors = collect((array) $kit?->colors)->map(fn ($c) => is_array($c) ? ($c['hex'] ?? null) : $c)->filter()->implode(', ');

        return implode("\n", array_filter([
            $request,
            "Marca: {$brand->name}.",
            $brand->description ? "Sobre a marca: {$brand->description}" : null,
            $colors !== '' ? "Cores da marca: {$colors}." : null,
        ]));
    }
}
