<?php

namespace App\Modules\Media\Services;

use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Media\Models\MediaAsset;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Http\ApiException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class MediaLibrary
{
    /** O tipo vem do conteúdo do arquivo, nunca da extensão enviada. */
    public const TYPES = [
        'image/jpeg' => ['image', 'jpg'], 'image/png' => ['image', 'png'],
        'image/webp' => ['image', 'webp'], 'image/gif' => ['image', 'gif'],
        'video/mp4' => ['video', 'mp4'], 'video/quicktime' => ['video', 'mov'],
    ];

    public function __construct(private readonly TenantContext $tenant, private readonly Thumbnailer $thumbnailer) {}

    public function upload(UploadedFile $file, array $attributes): MediaAsset
    {
        $mime = (string) $file->getMimeType();
        [$kind, $extension] = self::TYPES[$mime];
        $size = (int) $file->getSize();
        [$width, $height] = $kind === 'image' ? $this->dimensions($file, $size) : [null, null];
        $this->assertVideoSize($kind, $size);

        $workspaceId = $this->tenant->workspace()->id;
        $organizationId = $this->tenant->organization()->id;
        $id = strtolower((string) Str::ulid());
        $disk = config('socialhub.media.disk');
        $folder = "media/{$organizationId}/{$workspaceId}";
        $hash = hash_file('sha256', $file->getRealPath());

        $path = Storage::disk($disk)->putFileAs($folder, $file, "{$id}.{$extension}")
            ?: throw new ApiException('server_error', 'Não foi possível salvar o arquivo.', 500);
        $thumbnailPath = null;

        try {
            if ($kind === 'image' && ($thumbnail = $this->thumbnailer->make($file->getRealPath()))) {
                $thumbnailPath = "{$folder}/{$id}_thumb.{$thumbnail['extension']}";
                Storage::disk($disk)->put($thumbnailPath, $thumbnail['contents']);
            }

            return DB::transaction(function () use ($attributes, $file, $disk, $path, $thumbnailPath, $kind, $mime, $size, $width, $height, $hash, $workspaceId, $organizationId) {
                // Trava a organização para uploads simultâneos não estourarem a cota.
                Organization::whereKey($organizationId)->lockForUpdate()->first();

                app(PlanLimits::class)->assertActive(app(TenantContext::class)->organization()->id);
                if ((int) MediaAsset::sum('size') + $size > $this->quotaBytes()) {
                    throw new ApiException('storage_quota_exceeded', 'O armazenamento da organização está cheio.', 422);
                }

                return MediaAsset::create([
                    'workspace_id' => $workspaceId,
                    'brand_id' => $attributes['brand_id'] ?? null,
                    'folder_id' => $attributes['folder_id'] ?? null,
                    'uploaded_by' => $attributes['uploaded_by'],
                    'alt_text' => $attributes['alt_text'] ?? null,
                    'tags' => array_values($attributes['tags'] ?? []),
                    'is_favorite' => false,
                    'disk' => $disk, 'path' => $path, 'thumbnail_path' => $thumbnailPath,
                    'name' => $this->safeName($file->getClientOriginalName()),
                    'kind' => $kind, 'mime' => $mime, 'size' => $size, 'width' => $width, 'height' => $height,
                    'sha256' => $hash,
                    'duplicate_of' => MediaAsset::where('workspace_id', $workspaceId)->where('sha256', $hash)->oldest()->value('id'),
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete(array_filter([$path, $thumbnailPath]));

            throw $e;
        }
    }

    public function delete(MediaAsset $asset): void
    {
        $asset->delete();
        Storage::disk($asset->disk)->delete(array_filter([$asset->path, $asset->thumbnail_path]));
    }

    public function quotaBytes(): int
    {
        $organization = app(TenantContext::class)->organization()->id;
        $plan = app(PlanLimits::class);

        return ($plan->limit($organization, 'storage_mb') ?? (int) config('socialhub.media.quota_mb')) * 1024 * 1024;
    }

    private function dimensions(UploadedFile $file, int $size): array
    {
        $info = @getimagesize($file->getRealPath());

        if (! $info || $info[0] * $info[1] > 24_000_000) {
            throw ValidationException::withMessages(['file' => ['A imagem é inválida ou passa de 24 megapixels.']]);
        }

        if ($size > config('socialhub.media.max_image_mb') * 1024 * 1024) {
            throw ValidationException::withMessages(['file' => ['A imagem passa de '.config('socialhub.media.max_image_mb').' MB.']]);
        }

        return [$info[0], $info[1]];
    }

    private function assertVideoSize(string $kind, int $size): void
    {
        if ($kind === 'video' && $size > config('socialhub.media.max_video_mb') * 1024 * 1024) {
            throw ValidationException::withMessages(['file' => ['O vídeo passa de '.config('socialhub.media.max_video_mb').' MB.']]);
        }
    }

    private function safeName(string $name): string
    {
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F\/\\\\]/u', '', $name));

        return Str::limit($name !== '' ? $name : 'arquivo', 186, '');
    }
}
