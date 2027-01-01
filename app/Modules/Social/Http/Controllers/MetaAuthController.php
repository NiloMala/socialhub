<?php

namespace App\Modules\Social\Http\Controllers;

use App\Modules\Social\Providers\MetaGraph;
use App\Modules\Social\Services\MetaConnector;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Http\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Login do Facebook para Empresas (configuração com token de usuário). */
class MetaAuthController
{
    public function __construct(private readonly TenantContext $tenant, private readonly MetaGraph $graph) {}

    public function start(Request $request): JsonResponse
    {
        abort_unless($this->graph->configured(), 404);

        $data = $request->validate([
            'brand_id' => ['sometimes', 'nullable', 'string', Rule::exists('brands', 'id')
                ->where('workspace_id', $this->tenant->workspace()->id)->whereNull('deleted_at')],
            'consent' => ['required', 'accepted'],
        ]);

        $state = Str::random(40);
        Cache::put('meta-oauth:'.$state, [
            'user_id' => $request->user()->id,
            'organization_id' => $this->tenant->organization()->id,
            'workspace_id' => $this->tenant->workspace()->id,
            'brand_id' => $data['brand_id'] ?? null,
        ], now()->addMinutes(10));

        return new JsonResponse(['data' => ['url' => self::authorizeUrl($state)]]);
    }

    public static function authorizeUrl(string $state): string
    {
        return 'https://www.facebook.com/'.MetaGraph::VERSION.'/dialog/oauth?'.http_build_query([
            'client_id' => config('services.meta.app_id'),
            'redirect_uri' => config('services.meta.redirect'),
            'config_id' => config('services.meta.config_id'),
            'response_type' => 'code',
            'override_default_response_type' => 'true',
            'state' => $state,
        ]);
    }

    public function callback(Request $request, MetaConnector $connector): RedirectResponse|Response
    {
        $back = fn (string $query) => redirect(config('socialhub.frontend_url').'/contas?'.$query);
        // O estado vale uma vez e só para quem iniciou.
        $state = Cache::pull('meta-oauth:'.$request->query('state'));
        $user = $request->user();

        if (isset($state['link_id'])) {
            return app(PublicConnectionController::class)->oauthReturn($request, $state, 'meta');
        }

        if (! $state || ! $user || $state['user_id'] !== $user->id || ! is_string($request->query('code'))) {
            return $back('meta=erro');
        }

        $member = OrganizationMember::with('organization')
            ->where('organization_id', $state['organization_id'])->where('user_id', $user->id)->first();

        if (! $member || ! $member->can(Permission::AccountsManage) || ! $member->canAccessWorkspace($state['workspace_id'])) {
            return $back('meta=erro');
        }

        $this->tenant->set($member->organization, $member);

        try {
            $this->tenant->setWorkspace(Workspace::findOrFail($state['workspace_id']));
            $token = $this->graph->exchangeCode($request->query('code'), config('services.meta.redirect'));
            $result = $connector->connectAll($token, $state['workspace_id'], $state['brand_id'], $user->id);
        } catch (ApiException $e) {
            report($e);

            return $back('meta=erro');
        } finally {
            $this->tenant->clear();
        }

        return $back('meta=ok&contas='.$result['connected'].($result['limited'] ? '&limite=1' : ''));
    }
}
