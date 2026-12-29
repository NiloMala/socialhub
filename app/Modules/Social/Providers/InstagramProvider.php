<?php

namespace App\Modules\Social\Providers;

use Illuminate\Support\Sleep;

/** Contas profissionais (https://developers.facebook.com/docs/instagram-platform/content-publishing). */
class InstagramProvider extends MetaProvider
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
        return $this->once("instagram-post:{$session->externalId}:{$recordKey}", function () use ($session, $content) {
            $id = $session->externalId;
            $token = $session->accessToken;
            $container = $this->container($session, $content);

            $this->waitFor($container, $token);

            $media = (string) ($this->graph->post("{$id}/media_publish", $token, ['creation_id' => $container], publishing: true)['id'] ?? '')
                ?: throw ProviderException::unconfirmed();

            try {
                $url = (string) ($this->graph->get($media, $token, ['fields' => 'permalink'])['permalink'] ?? '');
            } catch (ProviderException) {
                $url = ''; // já publicado: falta só o link
            }

            return new PublishResult($media, $url ?: $this->profileUrl($session->username));
        });
    }

    /** Nada fica visível até o media_publish: estas chamadas podem ser repetidas. */
    private function container(ProviderSession $session, PublishContent $content): string
    {
        $create = fn (array $data) => (string) ($this->graph->post("{$session->externalId}/media", $session->accessToken, $data)['id'] ?? '')
            ?: throw ProviderException::unavailable();
        $image = fn (array $image) => array_filter(['image_url' => $image['url'], 'alt_text' => mb_substr($image['alt'], 0, 1000)]);

        if (count($content->images) === 1) {
            return $create($image($content->images[0]) + ['caption' => $content->text]);
        }

        $children = array_map(fn (array $item) => $create($image($item) + ['is_carousel_item' => 'true']), $content->images);

        foreach ($children as $child) {
            $this->waitFor($child, $session->accessToken);
        }

        return $create(['media_type' => 'CAROUSEL', 'children' => implode(',', $children), 'caption' => $content->text]);
    }

    private function waitFor(string $container, #[\SensitiveParameter] string $token): void
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $status = $this->graph->get($container, $token, ['fields' => 'status_code'])['status_code'] ?? '';

            if ($status === 'FINISHED' || $status === 'PUBLISHED') {
                return;
            }
            if ($status === 'ERROR' || $status === 'EXPIRED') {
                throw ProviderException::rejected(0);
            }

            Sleep::for(3)->seconds();
        }

        throw ProviderException::unavailable();
    }
}
