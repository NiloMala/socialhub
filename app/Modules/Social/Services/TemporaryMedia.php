<?php

namespace App\Modules\Social\Services;

use Closure;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/** A Meta busca a mídia por URL: publicamos um link assinado e apagamos o arquivo depois. */
class TemporaryMedia
{
    public const DISK = 'local';

    public const DIRECTORY = 'meta-temp';

    public const TYPES = ['jpg' => 'image/jpeg', 'mp4' => 'video/mp4', 'mov' => 'video/quicktime'];

    /**
     * @param  list<array{contents: string, mime: string, width: int, height: int, alt: string}>  $images
     * @param  ?array{disk: string, path: string, mime: string}  $video
     * @param  Closure(list<array>, ?array): mixed  $use
     */
    public function share(array $images, ?array $video, Closure $use): mixed
    {
        $paths = [];
        $publish = function (string $extension, mixed $contents) use (&$paths) {
            $name = Str::random(40).'.'.$extension;
            Storage::disk(self::DISK)->put($paths[] = self::DIRECTORY.'/'.$name, $contents);

            return URL::temporarySignedRoute('meta.media', now()->addHour(), ['file' => $name]);
        };

        try {
            foreach ($images as $i => $image) {
                $images[$i]['url'] = $publish('jpg', $image['contents']);
            }

            if ($video) {
                // Em fluxo: o vídeo não passa inteiro pela memória.
                $extension = $video['mime'] === 'video/quicktime' ? 'mov' : 'mp4';
                $video['url'] = $publish($extension, Storage::disk($video['disk'])->readStream($video['path']));
            }

            return $use($images, $video);
        } finally {
            Storage::disk(self::DISK)->delete($paths);
        }
    }
}
