<?php

namespace App\Modules\Insights\Listeners;

use App\Models\User;
use App\Modules\Insights\Notifications\PostFailedNotification;
use App\Modules\Insights\Services\Notifier;
use App\Modules\Posts\Events\PostFinished;
use App\Modules\Tenancy\Enums\Permission;
use Illuminate\Support\Facades\Notification;

class NotifyPostResult
{
    public function __construct(private readonly Notifier $notifier) {}

    public function handle(PostFinished $event): void
    {
        $post = $event->post;

        if ($post->status === 'published') {
            return;
        }

        $title = $post->status === 'failed' ? 'Uma publicação falhou' : 'Uma publicação falhou em parte das contas';
        $name = $post->title ?? mb_substr($post->text, 0, 100);

        $users = $this->notifier->send(
            Permission::PostsPublish, $post->workspace_id, 'post.failed',
            $title, $name, '/publicacoes/'.$post->id, [$post->created_by],
        );

        // O e-mail sai pela fila: uma falha no envio não atrapalha a publicação.
        $failures = $post->targets()->with('account')->where('status', 'failed')->get()
            ->map(fn ($t) => trim(($t->account?->display_name ?? 'Conta').': '.($t->error_message ?? 'erro não informado')))
            ->all();

        Notification::send(
            User::whereKey($users)->whereNotNull('email_verified_at')->get(),
            new PostFailedNotification($title, $name, $failures, $post->id),
        );
    }
}
