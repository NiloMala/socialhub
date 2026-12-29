<?php

namespace App\Modules\Posts\Services;

use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Models\PostTarget;

/** Texto final e validação por destino. Usado na interface, na API e no publicador. */
class PostContent
{
    public function finalText(Post $post, PostTarget $target): string
    {
        $text = trim($target->text ?? $post->text);
        $link = $this->finalLink($post);

        if ($link !== null && ! str_contains($text, $link)) {
            $text = trim($text."\n\n".$link);
        }

        return $text;
    }

    public function finalLink(Post $post): ?string
    {
        if (! $post->link) {
            return null;
        }

        $utm = [];
        foreach (array_filter($post->utm ?? []) as $key => $value) {
            $utm['utm_'.$key] = $value;
        }

        if ($utm === []) {
            return $post->link;
        }

        [$base, $fragment] = array_pad(explode('#', $post->link, 2), 2, null);
        $separator = str_contains($base, '?') ? '&' : '?';

        return $base.$separator.http_build_query($utm).($fragment !== null ? '#'.$fragment : '');
    }

    /** @return list<array{target_id: ?string, account_id: string, errors: list<string>, warnings: list<string>}> */
    public function validate(Post $post): array
    {
        $post->loadMissing(['targets.account', 'media']);

        return $post->targets->map(function (PostTarget $target) use ($post) {
            $errors = [];
            $warnings = [];
            $text = $this->finalText($post, $target);
            $media = $post->media;

            if (! $target->account || $target->account->status !== 'connected') {
                $errors[] = 'A conta não está conectada. Reconecte antes de publicar.';
            }
            if ($text === '' && $media->isEmpty()) {
                $errors[] = 'Escreva um texto ou adicione uma imagem.';
            }
            if ($target->account?->provider === 'instagram') {
                // Limites do guia de publicação do Instagram.
                if ($media->isEmpty()) {
                    $errors[] = 'O Instagram exige pelo menos uma imagem.';
                }
                if (mb_strlen($text) > 2200) {
                    $errors[] = 'O texto passa de 2200 caracteres ('.mb_strlen($text).').';
                }
                if (preg_match_all('/#[\p{L}\p{N}_]+/u', $text) > 30) {
                    $errors[] = 'No máximo 30 hashtags.';
                }
                if ($media->contains(fn ($m) => $m->kind === 'image' && $m->height && ($m->width / $m->height < 0.8 || $m->width / $m->height > 1.91))) {
                    $errors[] = 'O Instagram aceita imagens entre 4:5 (retrato) e 1,91:1 (paisagem).';
                }
                if ($media->contains(fn ($m) => $m->kind === 'image' && $m->width < 320)) {
                    $errors[] = 'As imagens precisam ter pelo menos 320 pixels de largura.';
                }
            } elseif ($target->account?->provider === 'facebook') {
                if ($media->count() > 1) {
                    $errors[] = 'No Facebook, por enquanto, só uma imagem por post.';
                }
            } elseif ($target->account?->provider === 'telegram') {
                // sendMessage e legenda de mídia da Bot API.
                $max = $media->isEmpty() ? 4096 : 1024;
                if (mb_strlen($text) > $max) {
                    $errors[] = "O texto passa de {$max} caracteres (".mb_strlen($text).').';
                }
            } elseif (grapheme_strlen($text) > 300) {
                // Limites de app.bsky.feed.post e app.bsky.embed.images.
                $errors[] = 'O texto passa de 300 caracteres ('.grapheme_strlen($text).').';
            } elseif (strlen($text) > 3000) {
                $errors[] = 'O texto passa de 3000 bytes.';
            }
            if ($media->contains('kind', 'video')) {
                $errors[] = 'Publicação de vídeo ainda não é suportada.';
            }
            if ($media->count() > 4) {
                $errors[] = 'No máximo 4 imagens.';
            }
            if ($media->contains(fn ($m) => $m->kind === 'image' && $m->size > 2_000_000)) {
                $warnings[] = 'Imagens acima de 2 MB serão comprimidas.';
            }
            if ($media->contains(fn ($m) => $m->mime === 'image/gif')) {
                $warnings[] = 'GIFs podem aparecer sem animação.';
            }
            if ($media->contains(fn ($m) => ! $m->alt_text)) {
                $warnings[] = 'Há imagens sem texto alternativo.';
            }

            return [
                'target_id' => $target->id,
                'account_id' => $target->social_account_id,
                'errors' => $errors,
                'warnings' => $warnings,
            ];
        })->values()->all();
    }
}
