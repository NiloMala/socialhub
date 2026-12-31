<?php

namespace App\Modules\Posts\Http\Controllers;

use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Models\PostApprovalLink;
use App\Modules\Posts\Services\ApprovalLinks;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Http\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/** Gerar e cancelar o link. Só uma pessoa logada: um agente não escolhe quem aprova. */
class ApprovalLinkController
{
    public function __construct(private readonly TenantContext $tenant, private readonly ApprovalLinks $links) {}

    public function store(Request $request, string $post): JsonResponse
    {
        $this->assertPerson($request);
        $data = $request->validate(['publish_at' => ['sometimes', 'nullable', 'date', 'after:now', 'before:+1 year']]);
        $publishAt = isset($data['publish_at']) ? Carbon::parse($data['publish_at'])->utc() : null;
        abort_if($publishAt && ! $this->tenant->membership()->can(Permission::PostsPublish), 403);

        [$link, $token] = $this->links->create($this->find($post), $request->user()->id, $publishAt);
        $url = rtrim((string) config('app.url'), '/').'/aprovar/'.$token;

        return new JsonResponse(['data' => [
            'url' => $url,
            'message' => "Oi! Seu post está pronto para aprovar: {$url}",
            'publish_at' => $link->publish_at?->toIso8601ZuluString(),
            'expires_at' => $link->expires_at->toIso8601ZuluString(),
        ]], 201);
    }

    public function destroy(Request $request, string $post): Response
    {
        $this->assertPerson($request);
        PostApprovalLink::where('post_id', $this->find($post)->id)->whereNull('revoked_at')->whereNull('decided_at')
            ->update(['revoked_at' => now()]);

        return response()->noContent();
    }

    private function assertPerson(Request $request): void
    {
        if ($request->attributes->has('api_key')) {
            throw new ApiException('human_approval_required', 'O link de aprovação só pode ser gerado por uma pessoa no painel.', 403);
        }
    }

    private function find(string $id): Post
    {
        return Post::where('workspace_id', $this->tenant->workspace()->id)->findOrFail($id);
    }
}
