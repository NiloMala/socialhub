<?php

namespace App\Modules\Social\Services;

use Closure;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/** A Meta busca a imagem por URL: publicamos um link assinado e apagamos o arquivo depois. */
class TemporaryMedia
{
    public const DISK = 'local';

    public const DIRECTORY = 'meta-temp';

    /**
     * @param  list<array{contents: string, mime: string, width: int, height: int, alt: string}>  $images
     * @param  Closure(list<array>): mixed  $use
     */
    public function share(array $images, Closure $use): mixed
    {
        $paths = [];

        try {
            foreach ($images as $i => $image) {
                $name = Str::random(40).'.jpg';
                Storage::disk(self::DISK)->put($paths[] = self::DIRECTORY.'/'.$name, $image['contents']);
                $images[$i]['url'] = URL::temporarySignedRoute('meta.media', now()->addHour(), ['file' => $name]);
            }

            return $use($images);
        } finally {
            Storage::disk(self::DISK)->delete($paths);
        }
    }
}
