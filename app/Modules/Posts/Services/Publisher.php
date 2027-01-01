<?php

namespace App\Modules\Posts\Services;

use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Posts\Events\PostFinished;
use App\Modules\Posts\Jobs\PublishTarget;
use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Models\PostTarget;
use App\Modules\Social\Providers\ProviderException;
use App\Modules\Social\Providers\PublishContent;
use App\Modules\Social\Providers\PublishResult;
use App\Modules\Social\Services\AccountConnection;
use App\Modules\Social\Services\ProviderRegistry;
use App\Modules\Social\Services\TemporaryMedia;
use App\Support\Http\ApiException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * O banco é a fila de verdade: se um job se perder, o agendador o recria.
 * Requer o TenantContext da organização do post.
 */
class Publisher
{
    public const MAX_ATTEMPTS = 5;

    private const BACKOFF = [1 => 60, 2 => 300, 3 => 900, 4 => 3600];

    public function __construct(
        private readonly AccountConnection $connection,
        private readonly ProviderRegistry $providers,
        private readonly PostContent $content,
        private readonly ImagePreparer $images,
        private readonly TemporaryMedia $temporary,
    ) {}

    /** Coloca na fila os destinos ainda não publicados. */
    public function enqueue(Post $post, ?array $onlyStatuses = null): void
    {
        DB::transaction(function () use ($post, $onlyStatuses) {
            $post->targets()
                ->whereNotIn('status', ['published', 'processing'])
                ->when($onlyStatuses, fn ($q) => $q->whereIn('status', $onlyStatuses))
                ->update([
                    'status' => 'queued', 'attempts' => 0, 'next_attempt_at' => now(),
                    'error_code' => null, 'error_message' => null,
                ]);
            $post->syncStatus();
        });

        foreach ($post->targets()->where('status', 'queued')->get() as $target) {
            PublishTarget::dispatch($target->organization_id, $target->id)->afterCommit();
        }
    }

    public function publish(string $targetId): void
    {
        // Só um worker consegue passar de queued para processing.
        $claimed = PostTarget::whereKey($targetId)->where('status', 'queued')
            ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->update(['status' => 'processing', 'attempts' => DB::raw('attempts + 1'), 'updated_at' => now()]);

        if (! $claimed) {
            return;
        }

        $target = PostTarget::with(['post.media', 'account'])->findOrFail($targetId);
        $post = $target->post;
        $post->syncStatus();

        try {
            // A chave é gravada antes do envio: uma nova tentativa reconhece o que já saiu.
            if (! $target->record_key) {
                $target->update(['record_key' => RecordKey::generate()]);
            }

            $result = $this->send($post, $target);
            $target->update([
                'status' => 'published', 'external_id' => $result->externalId, 'external_url' => $result->url,
                'published_at' => now(), 'next_attempt_at' => null, 'error_code' => null, 'error_message' => null,
            ]);
            $post->log('published', $target->account->provider === 'tiktok'
                ? 'Rascunho enviado ao TikTok de '.$target->account->username.'. Abra o aplicativo para publicar.'
                : 'Publicado em @'.$target->account->username, $target->id);
        } catch (ApiException $e) {
            $this->fail($post, $target, $e->errorCode, $e->getMessage(),
                in_array($e->errorCode, ['provider_unavailable', 'provider_rate_limited'], true));
        } catch (Throwable $e) {
            report($e);
            $this->fail($post, $target, 'server_error', 'Erro inesperado ao publicar.', true);
        }

        $post->refresh()->syncStatus();

        if (in_array($post->status, ['published', 'partially_published', 'failed'], true)) {
            event(new PostFinished($post));
        }
    }

    private function send(Post $post, PostTarget $target): PublishResult
    {
        app(PlanLimits::class)->assertActive($target->organization_id);
        app(PostLinks::class)->ensure($post, $target);

        $errors = collect($this->content->validate($post))->firstWhere('target_id', $target->id)['errors'] ?? [];
        $target->load('trackingLink');

        if ($errors !== []) {
            throw new ApiException('validation_failed', implode(' ', $errors), 422);
        }

        $network = $target->account->provider;
        $meta = in_array($network, ['facebook', 'instagram', 'threads'], true);
        $asset = $post->media->firstWhere('kind', 'video');
        $video = $asset ? ['disk' => $asset->disk, 'path' => $asset->path, 'mime' => $asset->mime] : null;
        $images = $post->media->where('kind', 'image')->values()->map(fn ($asset) => $meta
            // Largura máxima do Instagram; os dois recebem JPEG.
            ? $this->images->prepare($asset, $post->format === 'story' ? 1920 : 1440, jpegOnly: true)
            : $this->images->prepare($asset, jpegOnly: in_array($network, ['linkedin', 'pinterest'], true)))->all();
        $text = $this->content->finalText($post, $target);
        $format = $post->format;
        $board = $target->account->board_id;
        $provider = $this->providers->get($network);
        $deliver = function (array $images, ?array $video) use ($provider, $target, $text, $format, $board): PublishResult {
            $content = new PublishContent($text, $images, $video, $format, $board);

            try {
                return $provider->publish($this->connection->session($target->account), $target->record_key, $content);
            } catch (ProviderException $e) {
                if ($e->errorCode !== 'provider_auth_failed') {
                    throw $e;
                }
            }

            // Token de acesso vencido: renova uma vez.
            $account = $this->connection->refresh($target->account);

            return $provider->publish($this->connection->session($account), $target->record_key, $content);
        };

        return $meta ? $this->temporary->share($images, $video, $deliver) : $deliver($images, $video);
    }

    private function fail(Post $post, PostTarget $target, string $code, string $message, bool $transient): void
    {
        $retry = $transient && $target->attempts < self::MAX_ATTEMPTS;

        $target->update([
            'status' => $retry ? 'queued' : 'failed',
            'next_attempt_at' => $retry ? now()->addSeconds(self::BACKOFF[$target->attempts] ?? 3600) : null,
            'error_code' => $code,
            'error_message' => mb_substr($message, 0, 500),
        ]);
        $post->log($retry ? 'retry_scheduled' : 'failed', $message, $target->id);
    }
}
