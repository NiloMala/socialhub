<?php

namespace App\Modules\Insights\Listeners;

use App\Modules\Insights\Services\Notifier;
use App\Modules\Posts\Events\PostFinished;
use App\Modules\Tenancy\Enums\Permission;

class NotifyPostResult
{
    public function __construct(private readonly Notifier $notifier) {}

    public function handle(PostFinished $event): void
    {
        $post = $event->post;

        if ($post->status === 'published') {
            return;
        }

        $this->notifier->send(
            Permission::PostsPublish, $post->workspace_id, 'post.failed',
            $post->status === 'failed' ? 'Uma publicação falhou' : 'Uma publicação falhou em parte das contas',
            $post->title ?? mb_substr($post->text, 0, 100), '/publicacoes/'.$post->id, [$post->created_by],
        );
    }
}
