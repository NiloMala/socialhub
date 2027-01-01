<?php

namespace App\Modules\Posts\Http\Controllers;

use App\Modules\Insights\Services\Notifier;
use App\Modules\Posts\Http\Resources\PostResource;
use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Services\LinkChecker;
use App\Modules\Posts\Services\PostContent;
use App\Modules\Posts\Services\PostWriter;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use App\Support\Http\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PostController
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly PostWriter $writer,
        private readonly PostContent $content,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $f = $request->validate([
            'status' => ['sometimes', 'string'],
            'brand_id' => ['sometimes', 'string'],
            'account_id' => ['sometimes', 'string'],
            'search' => ['sometimes', 'nullable', 'string', 'max:120'],
        ]);
        $search = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], (string) ($f['search'] ?? ''));

        $query = $this->query()
            ->when($f['status'] ?? null, fn ($q, $v) => $q->whereIn('status', explode(',', $v)))
            ->when($f['brand_id'] ?? null, fn ($q, $v) => $q->where('brand_id', $v))
            ->when($f['account_id'] ?? null, fn ($q, $v) => $q->whereHas('targets', fn ($t) => $t->where('social_account_id', $v)))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereRaw("text like ? escape '!'", ["%{$search}%"])
                ->orWhereRaw("title like ? escape '!'", ["%{$search}%"])))
            ->orderByDesc('created_at')->orderByDesc('id');

        return Pagination::respond($query, $request, PostResource::class);
    }

    public function show(string $post): PostResource
    {
        return new PostResource($this->find($post));
    }

    public function events(string $post): JsonResponse
    {
        return new JsonResponse(['data' => $this->find($post)->events()->get()->map(fn ($e) => [
            'id' => $e->id, 'type' => $e->type, 'message' => $e->message, 'target_id' => $e->post_target_id,
            'user_id' => $e->user_id, 'created_at' => $e->created_at->toIso8601ZuluString(),
        ])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->writer->validate($request->all(), creating: true);
        $post = $this->writer->save(new Post([
            'workspace_id' => $this->tenant->workspace()->id, 'created_by' => $request->user()->id,
            'brand_id' => null, 'title' => null, 'link' => null, 'utm' => null, 'whatsapp_message' => null, 'published_at' => null,
        ]), $data);
        $post->log('created', userId: $request->user()->id);

        return (new PostResource($post))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $post): PostResource
    {
        $model = $this->find($post);
        $this->assertEditable($model);
        $this->writer->save($model, $this->writer->validate($request->all(), creating: false));
        $model->log('edited', userId: $request->user()->id);

        return new PostResource($model);
    }

    public function destroy(Request $request, string $post): Response
    {
        $model = $this->find($post);
        $this->assertEditable($model);
        $model->delete();
        Audit::record('post.deleted', $request->user()->id, $model->organization_id, $model);

        return response()->noContent();
    }

    public function duplicate(Request $request, string $post): JsonResponse
    {
        $source = $this->find($post);
        $copy = $this->writer->save(new Post([
            'workspace_id' => $source->workspace_id, 'created_by' => $request->user()->id, 'published_at' => null, 'whatsapp_message' => null,
        ]), [
            'brand_id' => $source->brand_id, 'title' => $source->title, 'text' => $source->text,
            'link' => $source->link, 'utm' => $source->utm, 'format' => $source->format,
            'whatsapp' => $source->whatsapp_message ? ['message' => $source->whatsapp_message] : null,
            'media_ids' => $source->media->pluck('id')->all(),
            'targets' => $source->targets->map(fn ($t) => ['account_id' => $t->social_account_id, 'text' => $t->text])->all(),
        ]);
        $copy->log('created', 'Duplicado', userId: $request->user()->id);

        return (new PostResource($copy))->response()->setStatusCode(201);
    }

    public function validation(string $post): JsonResponse
    {
        $model = $this->find($post);
        $results = collect($this->content->validate($model));
        // Só aqui: publicar não espera sites de terceiros responderem.
        $links = app(LinkChecker::class)->warnings([(string) $model->link, $model->text, ...$model->targets->pluck('text')->filter()->all()]);

        return new JsonResponse(['data' => $results->map(function (array $result) use ($links) {
            $result['warnings'] = [...$result['warnings'], ...$links];

            return $result;
        })->all()]);
    }

    public function submit(Request $request, string $post): PostResource
    {
        $resource = $this->transition($request, $post, ['draft', 'cancelled', 'failed'], 'pending_approval', 'submitted', requireValid: true);
        $model = $resource->resource;
        app(Notifier::class)->send(Permission::PostsApprove, $model->workspace_id, 'post.pending_approval',
            'Há uma publicação para aprovar', $model->title ?? mb_substr($model->text, 0, 100),
            '/publicacoes/'.$model->id, except: $request->user()->id);

        return $resource;
    }

    public function approve(Request $request, string $post): PostResource
    {
        return $this->transition($request, $post, ['pending_approval'], 'approved', 'approved');
    }

    public function reject(Request $request, string $post): PostResource
    {
        $request->validate(['comment' => ['required', 'string', 'max:500']]);

        return $this->transition($request, $post, ['pending_approval'], 'draft', 'rejected');
    }

    private function transition(Request $request, string $id, array $from, string $to, string $event, bool $requireValid = false): PostResource
    {
        $request->validate(['comment' => ['sometimes', 'nullable', 'string', 'max:500']]);
        $post = $this->find($id);

        if ($requireValid && ($errors = $this->content->errors($post))->isNotEmpty()) {
            throw new ApiException('post_invalid', $errors->implode(' '), 422);
        }

        if ($to === 'approved' && ! $post->targets()->exists()) {
            throw new ApiException('post_invalid', PostContent::NO_TARGETS, 422);
        }

        if (! Post::whereKey($post->id)->whereIn('status', $from)->update(['status' => $to])) {
            throw new ApiException('invalid_post_status', 'O post não está em um estado que permita essa ação.', 409);
        }

        $post->refresh()->load(['media', 'targets.account'])->log($event, $request->input('comment'), userId: $request->user()->id);
        Audit::record("post.{$event}", $request->user()->id, $post->organization_id, $post);

        return new PostResource($post);
    }

    private function query()
    {
        return Post::query()->with(['media', 'targets.account'])
            ->where('workspace_id', $this->tenant->workspace()->id)
            // O cliente não vê rascunhos internos.
            ->when($this->tenant->membership()->role === Role::Client, fn ($q) => $q->where('status', '!=', 'draft'));
    }

    private function find(string $id): Post
    {
        return $this->query()->findOrFail($id);
    }

    private function assertEditable(Post $post): void
    {
        if (! in_array($post->status, Post::EDITABLE, true)) {
            throw new ApiException('invalid_post_status', 'Cancele o agendamento antes de alterar. Posts publicados não podem ser alterados.', 409);
        }
    }
}
