<?php

namespace App\Modules\Posts\Services;

use App\Modules\Media\Models\MediaAsset;
use App\Support\Http\ApiException;
use Illuminate\Support\Facades\Storage;

/** Recodifica a imagem: remove metadados (inclusive GPS) e respeita o limite da rede. */
class ImagePreparer
{
    private const MAX_BYTES = 2_000_000;

    /** @return array{contents: string, mime: string, width: int, height: int, alt: string} */
    public function prepare(MediaAsset $asset, int $maxSide = 2000, bool $jpegOnly = false): array
    {
        $original = Storage::disk($asset->disk)->get($asset->path)
            ?? throw new ApiException('media_missing', 'Um arquivo do post não foi encontrado.', 422);
        $alt = (string) $asset->alt_text;

        // GIF segue como está para não perder a animação.
        if ($asset->mime === 'image/gif' && ! $jpegOnly && strlen($original) <= self::MAX_BYTES) {
            return ['contents' => $original, 'mime' => $asset->mime, 'width' => $asset->width, 'height' => $asset->height, 'alt' => $alt];
        }

        if (! function_exists('imagecreatefromstring')) {
            throw new ApiException('image_processing_unavailable', 'O servidor está sem processamento de imagens.', 422);
        }

        if (ini_parse_quantity((string) ini_get('memory_limit')) > 0 && ini_parse_quantity((string) ini_get('memory_limit')) < 256 * 1024 * 1024) {
            ini_set('memory_limit', '256M');
        }

        $source = @imagecreatefromstring($original)
            ?: throw new ApiException('media_invalid', 'Não foi possível ler uma imagem.', 422);
        $source = $this->orient($source, $asset->mime, $original);
        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($maxSide, max($width, $height));

        foreach ([[1.0, 90], [1.0, 80], [0.8, 80], [0.6, 75], [0.4, 70]] as [$scale, $quality]) {
            $ratio = min(1, $side * $scale / max($width, $height));
            $w = max(1, (int) round($width * $ratio));
            $h = max(1, (int) round($height * $ratio));
            $target = imagecreatetruecolor($w, $h);
            imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
            imagecopyresampled($target, $source, 0, 0, 0, 0, $w, $h, $width, $height);

            ob_start();
            imagejpeg($target, null, $quality);
            $contents = (string) ob_get_clean();

            if (strlen($contents) <= self::MAX_BYTES) {
                return ['contents' => $contents, 'mime' => 'image/jpeg', 'width' => $w, 'height' => $h, 'alt' => $alt];
            }
        }

        throw new ApiException('media_too_large', 'Não foi possível comprimir uma imagem para 2 MB.', 422);
    }

    /** A rotação fica no EXIF, que é descartado; aplica antes. Exige a extensão exif. */
    private function orient(\GdImage $image, string $mime, string $contents): \GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($contents));
        $angle = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 0] ?? 0;

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }
}
