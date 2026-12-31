<?php

namespace App\Modules\Posts\Http\Controllers;

use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Posts\Http\Resources\PostResource;
use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Services\PostContent;
use App\Modules\Posts\Services\PostWriter;
use App\Modules\Posts\Services\Publisher;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublishingController
{
    private const STARTABLE = ['draft', 'approved', 'scheduled', 'cancelled', 'failed'];

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly PostContent $content,
        private readonly Publisher $publisher,
    ) {}

    public function schedule(Request $request, string $post): PostResource
    {
        $data = $request->validate(['scheduled_at' => ['required', 'date', 'after:now', 'before:+1 year']]);
        $model = $this->find($post);
        $this->assertPersonForYouTube($request, $model->targets()->pluck('social_account_id')->all());
        $this->assertValid($model);
        $at = Carbon::parse($data['scheduled_at'])->utc();

        // Quem só agenda não publica na prática: a pessoa precisa de tempo para ver e cancelar.
        $key = $request->attributes->get('api_key');
        if ($key && ! $key->allows(Permission::PostsPublish) && $at->lt(now()->addHour())) {
            throw new ApiException('schedule_too_soon', 'Esta conexão só agenda com pelo menos 1 hora de antecedência, para uma pessoa poder revisar.', 422);
        }

        $this->claim($model, self::STARTABLE, ['status' => 'scheduled', 'scheduled_at' => $at]);
        $model->targets()->where('status', '!=', 'published')
            ->update(['status' => 'scheduled', 'error_code' => null, 'error_message' => null]);
        $this->record($request, $model, 'scheduled', 'Agendado para '.$at->toIso8601ZuluString());

        return $this->show($model);
    }

    public function publish(Request $request, string $post): PostResource
    {
        $model = $this->find($post);
        $this->assertPersonForYouTube($request, $model->targets()->pluck('social_account_id')->all());
        $this->assertValid($model);
        $this->claim($model, self::STARTABLE, ['status' => 'queued', 'scheduled_at' => null]);
        $this->record($request, $model, 'publish_requested');
        $this->publisher->enqueue($model);

        return $this->show($model);
    }

    public function retry(Request $request, string $post): PostResource
    {
        $model = $this->find($post);

        if (! in_array($model->status, ['failed', 'partially_published'], true)) {
            throw new ApiException('invalid_post_status', 'Não há falhas para tentar de novo.', 409);
        }

        $this->assertPersonForYouTube($request, $model->targets()->where('status', 'failed')->pluck('social_account_id')->all());

        $this->record($request, $model, 'retry_requested');
        $this->publisher->enqueue($model, onlyStatuses: ['failed']);

        return $this->show($model);
    }

    public function cancel(Request $request, string $post): PostResource
    {
        $model = $this->find($post);

        DB::transaction(function () use ($model) {
            $this->claim($model, ['scheduled', 'queued'], ['status' => 'cancelled', 'scheduled_at' => null]);
            $model->targets()->whereIn('status', ['scheduled', 'queued'])
                ->update(['status' => 'cancelled', 'next_attempt_at' => null]);
            // Um destino pode já ter saído ou estar saindo: o estado reflete isso.
            $model->syncStatus();
        });
        $this->record($request, $model, 'cancelled');

        return $this->show($model);
    }

    public function calendar(Request $request): JsonResponse
    {
        $data = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after:from']]);
        $from = Carbon::parse($data['from'])->utc();
        $to = Carbon::parse($data['to'])->utc();

        if ($from->diffInDays($to) > 62) {
            throw ValidationException::withMessages(['to' => ['O intervalo máximo é de 62 dias.']]);
        }

        $posts = Post::with(['media', 'targets.account'])
            ->where('workspace_id', $this->tenant->workspace()->id)
            ->where(fn ($q) => $q->whereBetween('scheduled_at', [$from, $to])->orWhereBetween('published_at', [$from, $to]))
            ->limit(1000)->get()
            ->sortBy(fn (Post $p) => $p->scheduled_at ?? $p->published_at)->values();

        return new JsonResponse(['data' => PostResource::collection($posts)->resolve($request)]);
    }

    /** CSV com as colunas scheduled_at e text. Tudo ou nada. */
    public function import(Request $request, PostWriter $writer): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:512', 'mimetypes:text/plain,text/csv,application/csv'],
            'account_ids' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'account_ids.*' => ['string', 'distinct'],
        ]);

        $this->assertPersonForYouTube($request, $data['account_ids']);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($h) => strtolower(trim((string) $h, " \t\xEF\xBB\xBF")), fgetcsv($handle, escape: '') ?: []);

        if (array_diff(['scheduled_at', 'text'], $header) !== []) {
            throw ValidationException::withMessages(['file' => ['O CSV precisa das colunas scheduled_at e text.']]);
        }

        $rows = [];
        while (($line = fgetcsv($handle, escape: '')) !== false && count($rows) <= 100) {
            if ($line !== [null]) {
                $rows[] = array_combine($header, array_pad(array_slice($line, 0, count($header)), count($header), ''));
            }
        }
        fclose($handle);

        if ($rows === [] || count($rows) > 100) {
            throw ValidationException::withMessages(['file' => ['Envie de 1 a 100 linhas.']]);
        }

        $created = DB::transaction(function () use ($rows, $data, $request, $writer) {
            $errors = [];
            $posts = [];
            $timezone = $this->tenant->organization()->timezone;

            foreach ($rows as $i => $row) {
                $line = $i + 2;

                try {
                    // Sem fuso na planilha, vale o da organização.
                    $at = Carbon::parse($row['scheduled_at'], $timezone)->utc();
                } catch (\Throwable) {
                    $errors["line.{$line}"] = ['Data inválida.'];

                    continue;
                }

                if ($row['scheduled_at'] === '' || $at->isPast()) {
                    $errors["line.{$line}"] = ['A data precisa ser futura.'];

                    continue;
                }

                $post = $writer->save(new Post([
                    'workspace_id' => $this->tenant->workspace()->id, 'created_by' => $request->user()->id,
                    'brand_id' => null, 'title' => null, 'link' => null, 'utm' => null, 'published_at' => null,
                ]), $writer->validate([
                    'text' => $row['text'],
                    'targets' => array_map(fn ($id) => ['account_id' => $id], $data['account_ids']),
                ], creating: true));

                $problems = collect($this->content->validate($post))->flatMap(fn ($r) => $r['errors'])->unique();
                if ($problems->isNotEmpty()) {
                    $errors["line.{$line}"] = [$problems->implode(' ')];
                }

                app(PlanLimits::class)->consumePost($post);
                $post->update(['status' => 'scheduled', 'scheduled_at' => $at]);
                $post->targets()->update(['status' => 'scheduled']);
                $post->log('created', 'Importado de CSV', userId: $request->user()->id);
                $posts[] = $post->id;
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            return count($posts);
        });

        Audit::record('post.imported', $request->user()->id, $this->tenant->organization()->id, metadata: ['count' => $created]);

        return new JsonResponse(['data' => ['created' => $created]], 201);
    }

    /**
     * A política da API do YouTube proíbe publicar por agente, MCP ou automação sem a aprovação
     * de uma pessoa a cada envio: chave de API cria o rascunho, quem publica é quem está logado.
     *
     * @param  list<string>  $accountIds
     */
    private function assertPersonForYouTube(Request $request, array $accountIds): void
    {
        if ($request->attributes->has('api_key')
            && SocialAccount::whereKey($accountIds)->where('provider', 'youtube')->exists()) {
            throw new ApiException('human_approval_required',
                'Publicações no YouTube precisam ser publicadas ou agendadas por uma pessoa no painel. Envie o rascunho para aprovação.', 403);
        }
    }

    private function find(string $id): Post
    {
        return Post::where('workspace_id', $this->tenant->workspace()->id)->findOrFail($id);
    }

    private function claim(Post $post, array $from, array $values): void
    {
        DB::transaction(function () use ($post, $from, $values) {
            if (! Post::whereKey($post->id)->whereIn('status', $from)->update($values)) {
                throw new ApiException('invalid_post_status', 'O post não está em um estado que permita essa ação.', 409);
            }

            if (in_array($values['status'], ['scheduled', 'queued'], true)) {
                app(PlanLimits::class)->consumePost($post);
            }
        });

        $post->refresh();
    }

    private function assertValid(Post $post): void
    {
        app(PlanLimits::class)->assertActive($post->organization_id);

        $errors = collect($this->content->validate($post))->flatMap(fn ($r) => $r['errors'])->unique();

        if ($errors->isNotEmpty()) {
            throw new ApiException('post_invalid', $errors->implode(' '), 422);
        }
    }

    private function record(Request $request, Post $post, string $event, ?string $message = null): void
    {
        $post->log($event, $message, userId: $request->user()->id);
        Audit::record("post.{$event}", $request->user()->id, $post->organization_id, $post);
    }

    private function show(Post $post): PostResource
    {
        return new PostResource($post->refresh()->load(['media', 'targets.account']));
    }
}
