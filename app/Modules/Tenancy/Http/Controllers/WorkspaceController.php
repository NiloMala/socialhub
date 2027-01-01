<?php

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Brands\Models\Brand;
use App\Modules\Developers\Models\ApiKey;
use App\Modules\Developers\Services\OAuthGrants;
use App\Modules\Media\Models\MediaAsset;
use App\Modules\Posts\Models\Post;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Http\Resources\WorkspaceResource;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use App\Support\Http\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WorkspaceController
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function index(Request $request): JsonResponse
    {
        return Pagination::respond($this->query()->orderBy('name'), $request, WorkspaceResource::class);
    }

    public function show(string $workspace): WorkspaceResource
    {
        return new WorkspaceResource($this->query()->findOrFail($workspace));
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($this->tenant->membership()->all_workspaces, 403);
        $data = $this->validated($request);

        $workspace = Workspace::create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
        ]);
        $this->audit($request, 'workspace.created', $workspace);

        return (new WorkspaceResource($this->query()->findOrFail($workspace->id)))
            ->response()->setStatusCode(201);
    }

    public function update(Request $request, string $workspace): WorkspaceResource
    {
        $model = $this->query()->findOrFail($workspace);
        $model->update($this->validated($request, $model->id));
        $this->audit($request, 'workspace.updated', $model);

        return new WorkspaceResource($model);
    }

    public function destroy(Request $request, string $workspace): Response
    {
        abort_unless($this->tenant->membership()->all_workspaces, 403);

        DB::transaction(function () use ($request, $workspace) {
            // Trava a organização para duas exclusões simultâneas não apagarem o último.
            Organization::whereKey($this->tenant->organization()->id)->lockForUpdate()->first();

            $model = Workspace::findOrFail($workspace);

            if (Workspace::count() === 1) {
                throw new ApiException('last_workspace', 'A organização precisa de pelo menos um workspace.', 409);
            }

            if (Brand::where('workspace_id', $model->id)->exists()) {
                throw new ApiException('workspace_not_empty', 'Exclua as marcas deste workspace antes.', 409);
            }

            if (SocialAccount::where('workspace_id', $model->id)->where('status', '!=', SocialAccount::DISCONNECTED)->exists()) {
                throw new ApiException('workspace_not_empty', 'Desconecte as contas sociais deste workspace antes.', 409);
            }

            if (MediaAsset::where('workspace_id', $model->id)->exists()) {
                throw new ApiException('workspace_not_empty', 'Exclua os arquivos deste workspace antes.', 409);
            }

            if (Post::where('workspace_id', $model->id)->exists()) {
                throw new ApiException('workspace_not_empty', 'Este workspace tem publicações.', 409);
            }

            Brand::onlyTrashed()->where('workspace_id', $model->id)->forceDelete();
            // O workspace sai das listas; a chave que ficar sem nenhum morre, nunca vira chave de todos.
            $granted = DB::table('api_key_workspace')->where('workspace_id', $model->id)->pluck('api_key_id');

            foreach (ApiKey::query()->whereKey($granted)->get() as $key) {
                $remaining = array_values(array_diff($key->workspaceIds(), [$model->id]));
                $key->setWorkspaces($remaining);

                if ($remaining === [] && ! $key->revoked_at) {
                    $key->update(['revoked_at' => now()]);
                    app(OAuthGrants::class)->revokeTokens($key);
                }
            }

            $model->delete();
            $this->audit($request, 'workspace.deleted', $model);
        });

        return response()->noContent();
    }

    private function query()
    {
        $member = $this->tenant->membership();

        $key = request()->attributes->get('api_key');

        return Workspace::query()->withCount('brands')->when(
            ! $member->all_workspaces,
            fn ($query) => $query->whereKey($member->workspaces()->pluck('workspaces.id')),
        )->when($key && ! $key->all_workspaces, fn ($query) => $query->whereKey($key->workspaceIds()));
    }

    private function validated(Request $request, ?string $ignoreId = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'min:2', 'max:120',
                Rule::unique('workspaces', 'name')
                    ->where('organization_id', $this->tenant->organization()->id)
                    ->ignore($ignoreId),
            ],
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'workspace', 100, '');

        return Workspace::where('slug', $base)->exists() ? $base.'-'.Str::lower(Str::random(8)) : $base;
    }

    private function audit(Request $request, string $action, Workspace $workspace): void
    {
        Audit::record($action, $request->user()->id, $workspace->organization_id, $workspace);
    }
}
