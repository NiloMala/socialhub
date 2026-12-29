<?php

namespace App\Modules\Social\Providers;

/** Páginas do Facebook (https://developers.facebook.com/docs/pages-api/posts). */
class FacebookProvider extends MetaProvider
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
        return $this->once("facebook-post:{$session->externalId}:{$recordKey}", function () use ($session, $content) {
            $page = $session->externalId;

            $data = $content->images === []
                ? $this->graph->post("{$page}/feed", $session->accessToken, ['message' => $content->text], publishing: true)
                : $this->graph->post("{$page}/photos", $session->accessToken, array_filter([
                    'url' => $content->images[0]['url'], 'caption' => $content->text,
                ]), publishing: true);

            $id = (string) ($data['post_id'] ?? $data['id'] ?? '') ?: throw ProviderException::unconfirmed();

            return new PublishResult($id, 'https://www.facebook.com/'.$id);
        });
    }
}
