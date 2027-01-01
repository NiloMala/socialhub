<?php

namespace App\Modules\Posts\Services;

use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Models\PostTarget;
use Illuminate\Support\Collection;

/** Texto final e validação por destino. Usado na interface, na API e no publicador. */
class PostContent
{
    public function finalText(Post $post, PostTarget $target, bool $tracked = true): string
    {
        $text = trim($target->text ?? $post->text);
        $links = app(PostLinks::class);
        $link = $tracked && $links->applies($post, $target) ? $links->url($target) : $this->finalLink($post);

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

    public const NO_TARGETS = 'Escolha ao menos uma conta de destino.';

    /**
     * Tudo que impede o post de seguir adiante, incluindo a falta de destino.
     *
     * @return Collection<int, string>
     */
    public function errors(Post $post): Collection
    {
        $results = $this->validate($post);

        return $results === []
            ? collect([self::NO_TARGETS])
            : collect($results)->flatMap(fn (array $r) => $r['errors'])->unique()->values();
    }

    /** @return list<array{target_id: ?string, account_id: string, errors: list<string>, warnings: list<string>}> */
    public function validate(Post $post): array
    {
        $post->loadMissing(['targets.account', 'media']);

        return $post->targets->map(function (PostTarget $target) use ($post) {
            $errors = [];
            $warnings = [];
            $text = $this->finalText($post, $target);
            // O que a pessoa escreveu, sem o link que o sistema acrescenta.
            $authored = $this->finalText($post, $target, tracked: false);
            $media = $post->media;

            if (! $target->account || $target->account->status !== 'connected') {
                $errors[] = 'A conta não está conectada. Reconecte antes de publicar.';
            }
            if ($authored === '' && $media->isEmpty()) {
                $errors[] = 'Escreva um texto ou adicione uma imagem.';
            }
            $network = $target->account?->provider;
            $meta = in_array($network, ['facebook', 'instagram'], true);
            $videos = $media->where('kind', 'video')->count();

            if ($videos > 0 && ! $meta && ! in_array($network, ['threads', 'youtube', 'tiktok'], true)) {
                $errors[] = 'Vídeo ainda não é publicado nesta rede.';
            }
            if ($videos > 0 && $media->count() > 1) {
                $errors[] = 'Publique um vídeo sozinho, sem outros arquivos.';
            }

            if ($post->format === 'story') {
                if (! $meta) {
                    $errors[] = 'Stories só existem no Facebook e no Instagram.';
                } elseif ($media->count() !== 1) {
                    $errors[] = 'O Story leva exatamente uma imagem ou um vídeo.';
                } elseif ($media->first()->kind === 'image' && $media->first()->height && $media->first()->width / $media->first()->height > 0.6) {
                    $warnings[] = 'O ideal para Stories é o formato vertical 9:16.';
                }
                if ($text !== '') {
                    $warnings[] = 'O texto não aparece no Story: coloque-o na imagem ou no vídeo.';
                }
            } elseif ($network === 'instagram') {
                // Limites do guia de publicação do Instagram.
                if ($media->isEmpty()) {
                    $errors[] = 'O Instagram exige uma imagem ou um vídeo.';
                }
                if (mb_strlen($text) > 2200) {
                    $errors[] = 'O texto passa de 2200 caracteres ('.mb_strlen($text).').';
                }
                if (preg_match_all('/#[\p{L}\p{N}_]+/u', $text) > 30) {
                    $errors[] = 'No máximo 30 hashtags.';
                }
                $images = $media->where('kind', 'image');
                if ($images->contains(fn ($m) => $m->height && ($m->width / $m->height < 0.8 || $m->width / $m->height > 1.91))) {
                    $errors[] = 'O Instagram aceita imagens entre 4:5 (retrato) e 1,91:1 (paisagem).';
                }
                if ($images->contains(fn ($m) => $m->width < 320)) {
                    $errors[] = 'As imagens precisam ter pelo menos 320 pixels de largura.';
                }
            } elseif ($network === 'facebook') {
                if ($media->count() > 1) {
                    $errors[] = 'No Facebook, por enquanto, só um arquivo por post.';
                }
            } elseif ($network === 'threads') {
                // 500 caracteres; emoji conta pelos bytes.
                $length = mb_strlen($text);
                preg_match_all('/[\x{2600}-\x{27BF}\x{1F000}-\x{1FAFF}]/u', $text, $emojis);
                $length += strlen(implode('', $emojis[0])) - count($emojis[0]);
                if ($length > 500) {
                    $errors[] = "O texto passa de 500 caracteres ({$length}).";
                }
            } elseif ($network === 'tiktok') {
                if ($videos !== 1 || $media->count() !== 1) {
                    $errors[] = 'O TikTok recebe exatamente um vídeo.';
                }
                $warnings[] = 'O TikTok recebe como rascunho: abra o aplicativo, escreva a legenda e publique por lá.';
            } elseif ($network === 'youtube') {
                if ($videos !== 1 || $media->count() !== 1) {
                    $errors[] = 'O YouTube exige exatamente um vídeo.';
                }
                if ($authored === '') {
                    $errors[] = 'Escreva o texto: a primeira linha vira o título do vídeo.';
                }
                if (mb_strlen($text) > 5000) {
                    $errors[] = 'A descrição passa de 5000 caracteres ('.mb_strlen($text).').';
                }
            } elseif ($network === 'pinterest') {
                // Título e descrição do POST /v5/pins.
                if ($videos > 0 || $media->count() !== 1) {
                    $errors[] = 'O Pinterest recebe exatamente uma imagem.';
                }
                if (mb_strlen($text) > 800) {
                    $errors[] = 'O texto passa de 800 caracteres ('.mb_strlen($text).').';
                }
            } elseif ($network === 'linkedin') {
                // A documentação não informa o limite; 3000 é o do compositor do LinkedIn.
                if (mb_strlen($text) > 3000) {
                    $errors[] = 'O texto passa de 3000 caracteres ('.mb_strlen($text).').';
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
            if ($post->format !== 'story') {
                $kit = app(KitGuard::class)->check($post, $target->account, trim($authored."\n".$post->whatsapp_message));
                array_push($errors, ...$kit['errors']);
                array_push($warnings, ...$kit['warnings']);
            }
            $links = app(PostLinks::class);
            if ($links->applies($post, $target) && ! $links->number($post)) {
                $errors[] = 'Cadastre o WhatsApp da empresa no kit da marca escolhida na publicação.';
            } elseif ($links->wanted($post) && ! $links->applies($post, $target)) {
                $warnings[] = 'Nesta publicação o link do WhatsApp não é clicável e não será adicionado.';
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
