<?php

namespace App\Modules\Media\Http\Controllers;

use App\Modules\Media\Models\MediaAsset;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** A assinatura da URL é a autorização: só quem pôde ver o registro a recebe. */
class MediaFileController
{
    public function __invoke(Request $request, TenantContext $tenant, string $id, string $variant): Response
    {
        abort_unless($request->hasValidRelativeSignature(), 403);

        $asset = $tenant->withoutTenant(fn () => MediaAsset::findOrFail($id));
        $path = $variant === 'thumbnail' ? $asset->thumbnail_path : $asset->path;
        $disk = Storage::disk($asset->disk);
        abort_if($path === null || ! $disk->exists($path), 404);

        if (config("filesystems.disks.{$asset->disk}.driver") === 's3') {
            return redirect()->away($disk->temporaryUrl($path, now()->addMinutes(10)));
        }

        // BinaryFileResponse atende Range, necessário para avançar vídeos.
        return response()->file($disk->path($path), [
            'Content-Type' => $variant === 'thumbnail' ? 'image/webp' : $asset->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=1800',
        ]);
    }
}
