<?php

namespace App\Modules\Social\Providers;

use Illuminate\Support\Sleep;

/**
 * Páginas do Facebook: posts (docs/pages-api/posts), vídeos (docs/graph-api/reference/page/videos)
 * e Stories (docs/page-stories-api).
 */
class FacebookProvider extends MetaProvider implements ProvidesMetrics
{
    public function key(): string
    {
        return 'facebook';
    }

    public function profileUrl(string $username): string
    {
        return 'https://www.facebook.com/'.rawurlencode($username);
    }

    public function publish(ProviderSession $session, string $recordKey, PublishContent $content): PublishResult
    {
        $key = "facebook-post:{$session->externalId}:{$recordKey}";

        if ($done = $this->published($key)) {
            return $done;
        }

        if ($content->format === 'story') {
            return $this->story($key, $session, $content);
        }

        return $this->once($key, function () use ($session, $content) {
            $page = $session->externalId;
            $token = $session->accessToken;

            if ($content->video) {
                $id = (string) ($this->graph->post(MetaGraph::VIDEO_BASE."/{$page}/videos", $token, array_filter([
                    'file_url' => $content->video['url'], 'description' => $content->text,
                ]), publishing: true)['id'] ?? '') ?: throw ProviderException::unconfirmed();

                return new PublishResult($id, "https://www.facebook.com/{$page}/videos/{$id}");
            }

            $data = $content->images === []
                ? $this->graph->post("{$page}/feed", $token, ['message' => $content->text], publishing: true)
                : $this->graph->post("{$page}/photos", $token, array_filter([
                    'url' => $content->images[0]['url'], 'caption' => $content->text,
                ]), publishing: true);

            $id = (string) ($data['post_id'] ?? $data['id'] ?? '') ?: throw ProviderException::unconfirmed();

            return new PublishResult($id, 'https://www.facebook.com/'.$id);
        });
    }

    /** O envio prepara a mídia sem publicar; só a última chamada deixa o Story visível. */
    private function story(string $key, ProviderSession $session, PublishContent $content): PublishResult
    {
        $page = $session->externalId;
        $token = $session->accessToken;
        $result = function (array $data): PublishResult {
            $id = (string) ($data['post_id'] ?? '') ?: throw ProviderException::unconfirmed();

            return new PublishResult($id, 'https://www.facebook.com/'.$id);
        };

        if (! $content->video) {
            $photo = (string) ($this->graph->post("{$page}/photos", $token, ['url' => $content->images[0]['url'], 'published' => 'false'])['id'] ?? '')
                ?: throw ProviderException::unavailable();

            return $this->once($key, fn () => $result($this->graph->post("{$page}/photo_stories", $token, ['photo_id' => $photo], publishing: true)));
        }

        $start = $this->graph->post("{$page}/video_stories", $token, ['upload_phase' => 'start']);
        $video = (string) ($start['video_id'] ?? '') ?: throw ProviderException::unavailable();
        $this->graph->uploadFromUrl((string) ($start['upload_url'] ?? ''), $token, $content->video['url']);

        // A Meta baixa o arquivo depois: esperamos antes de apagá-lo.
        for ($attempt = 0; $attempt < 30; $attempt++) {
            $status = $this->graph->get($video, $token, ['fields' => 'status'])['status'] ?? [];

            if (($status['video_status'] ?? '') === 'error') {
                throw ProviderException::rejected(0);
            }
            if (($status['uploading_phase']['status'] ?? '') === 'complete') {
                break;
            }

            Sleep::for(5)->seconds();
        }

        return $this->once($key, fn () => $result($this->graph->post("{$page}/video_stories", $token, [
            'video_id' => $video, 'upload_phase' => 'finish',
        ], publishing: true)));
    }

    public function accountMetrics(ProviderSession $session): array
    {
        $data = $this->graph->get($session->externalId, $session->accessToken, ['fields' => 'followers_count']);

        return ['followers' => $this->count($data['followers_count'] ?? null), 'following' => null, 'posts_count' => null];
    }

    public function postMetrics(ProviderSession $session, array $externalIds): array
    {
        return $this->eachPost($externalIds, function (string $id) use ($session) {
            $data = $this->graph->get($id, $session->accessToken, [
                'fields' => 'shares,reactions.summary(total_count).limit(0),comments.summary(total_count).limit(0)',
            ]);

            return [
                'likes' => $this->count($data['reactions']['summary']['total_count'] ?? null),
                'replies' => $this->count($data['comments']['summary']['total_count'] ?? null),
                'reposts' => $this->count($data['shares']['count'] ?? null),
                'quotes' => null, 'bookmarks' => null,
            ];
        });
    }
}
