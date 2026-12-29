<?php

namespace App\Modules\Posts\Console;

use App\Modules\Posts\Jobs\PublishTarget;
use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Models\PostTarget;
use App\Modules\Posts\Services\Publisher;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Console\Command;

/** Roda a cada minuto: agendados vencidos, novas tentativas e destinos travados. */
class PublishDue extends Command
{
    protected $signature = 'posts:publish-due';

    protected $description = 'Envia para a fila as publicações vencidas';

    public function handle(TenantContext $tenant, Publisher $publisher): int
    {
        $due = $tenant->withoutTenant(fn () => Post::with('organization')
            ->where('status', 'scheduled')->where('scheduled_at', '<=', now())->orderBy('scheduled_at')->limit(200)->get());

        foreach ($due as $post) {
            $tenant->runFor($post->organization, function () use ($post, $publisher) {
                // Transição atômica: um cancelamento simultâneo vence ou perde por inteiro.
                if (Post::whereKey($post->id)->where('status', 'scheduled')->update(['status' => 'queued'])) {
                    $publisher->enqueue($post->refresh());
                }
            });
        }

        $pending = $tenant->withoutTenant(function () {
            // Worker morreu no meio: volta à fila. A chave do registro impede duplicar.
            PostTarget::where('status', 'processing')->where('updated_at', '<', now()->subMinutes(10))
                ->update(['status' => 'queued', 'next_attempt_at' => now()]);

            // Novas tentativas e jobs perdidos (a margem evita disputar com o job recém-criado).
            return PostTarget::where('status', 'queued')->where('next_attempt_at', '<=', now()->subSeconds(30))
                ->limit(500)->get(['id', 'organization_id']);
        });

        foreach ($pending as $target) {
            PublishTarget::dispatch($target->organization_id, $target->id);
        }

        return self::SUCCESS;
    }
}
