<?php

namespace App\Modules\Social\Providers;

use Illuminate\Support\Sleep;

/** Contas profissionais (https://developers.facebook.com/docs/instagram-platform/content-publishing). */
class InstagramProvider extends MetaProvider implements ProvidesMetrics
{
    public function key(): string
    {
        return 'instagram';
    }

    public function profileUrl(string $username): string
    {
        return 'https://www.instagram.com/'.rawurlencode($username).'/';
    }

    public function publish(ProviderSession $session, string $recordKey, PublishContent $content): PublishResult
    {
        $key = "instagram-post:{$session->externalId}:{$recordKey}";

        if ($done = $this->published($key)) {
            return $done;
        }

        $token = $session->accessToken;
        // Fora da trava: nada fica visível até o media_publish, então pode ser repetido.
        $container = $this->container($session, $content);
        // Vídeo demora para ser processado: a documentação pede até 5 minutos.
        $this->waitFor($container, $token, $content->video ? 10 : 3);

        return $this->once($key, function () use ($session, $container, $token) {
            $media = (string) ($this->graph->post("{$session->externalId}/media_publish", $token, ['creation_id' => $container], publishing: true)['id'] ?? '')
                ?: throw ProviderException::unconfirmed();

            try {
                $url = (string) ($this->graph->get($media, $token, ['fields' => 'permalink'])['permalink'] ?? '');
            } catch (ProviderException) {
                $url = ''; // já publicado: falta só o link
            }

            return new PublishResult($media, $url ?: $this->profileUrl($session->username));
        });
    }

    public function accountMetrics(ProviderSession $session): array
    {
        $data = $this->graph->get($session->externalId, $session->accessToken, ['fields' => 'followers_count,follows_count,media_count']);

        return [
            'followers' => $this->count($data['followers_count'] ?? null),
            'following' => $this->count($data['follows_count'] ?? null),
            'posts_count' => $this->count($data['media_count'] ?? null),
        ];
    }

    public function postMetrics(ProviderSession $session, array $externalIds): array
    {
        return $this->eachPost($externalIds, function (string $id) use ($session) {
            $data = $this->graph->get($id, $session->accessToken, ['fields' => 'like_count,comments_count']);

            return [
                'likes' => $this->count($data['like_count'] ?? null),
                'replies' => $this->count($data['comments_count'] ?? null),
                'reposts' => null, 'quotes' => null, 'bookmarks' => null,
            ];
        });
    }

    private function container(ProviderSession $session, PublishContent $content): string
    {
        $create = fn (array $data) => (string) ($this->graph->post("{$session->externalId}/media", $session->accessToken, $data)['id'] ?? '')
            ?: throw ProviderException::unavailable();
        $image = fn (array $image) => array_filter(['image_url' => $image['url'], 'alt_text' => mb_substr($image['alt'], 0, 1000)]);

        if ($content->format === 'story') {
            return $create(['media_type' => 'STORIES'] + ($content->video
                ? ['video_url' => $content->video['url']]
                : ['image_url' => $content->images[0]['url']]));
        }

        // Todo vídeo no feed vira Reels.
        if ($content->video) {
            return $create(['media_type' => 'REELS', 'video_url' => $content->video['url'], 'caption' => $content->text, 'share_to_feed' => 'true']);
        }

        if (count($content->images) === 1) {
            return $create($image($content->images[0]) + ['caption' => $content->text]);
        }

        $children = array_map(fn (array $item) => $create($image($item) + ['is_carousel_item' => 'true']), $content->images);

        foreach ($children as $child) {
            $this->waitFor($child, $session->accessToken, 3);
        }

        return $create(['media_type' => 'CAROUSEL', 'children' => implode(',', $children), 'caption' => $content->text]);
    }

    private function waitFor(string $container, #[\SensitiveParameter] string $token, int $seconds): void
    {
        for ($attempt = 0; $attempt < 30; $attempt++) {
            $status = $this->graph->get($container, $token, ['fields' => 'status_code'])['status_code'] ?? '';

            if ($status === 'FINISHED' || $status === 'PUBLISHED') {
                return;
            }
            if ($status === 'ERROR' || $status === 'EXPIRED') {
                throw ProviderException::rejected(0);
            }

            Sleep::for($seconds)->seconds();
        }

        throw ProviderException::unavailable();
    }
}
