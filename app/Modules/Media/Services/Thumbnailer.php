<?php

namespace App\Modules\Media\Services;

/** Miniatura com GD. Sem GD, ou se falhar, o arquivo fica sem miniatura. */
class Thumbnailer
{
    private const MAX_SIDE = 400;

    /** @return array{contents: string, extension: string}|null */
    public function make(string $file): ?array
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            return null;
        }

        // Imagens de 24 megapixels não cabem no limite padrão de 128 MB.
        if (ini_parse_quantity((string) ini_get('memory_limit')) > 0 && ini_parse_quantity((string) ini_get('memory_limit')) < 256 * 1024 * 1024) {
            ini_set('memory_limit', '256M');
        }

        $source = @imagecreatefromstring((string) file_get_contents($file));

        if (! $source) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $ratio = min(1, self::MAX_SIDE / max($width, $height));
        $w = max(1, (int) round($width * $ratio));
        $h = max(1, (int) round($height * $ratio));

        $target = imagecreatetruecolor($w, $h);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $w, $h, $width, $height);

        ob_start();
        imagewebp($target, null, 80);
        $contents = (string) ob_get_clean();

        return $contents === '' ? null : ['contents' => $contents, 'extension' => 'webp'];
    }
}
