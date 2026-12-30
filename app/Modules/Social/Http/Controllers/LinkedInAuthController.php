<?php

namespace App\Modules\Social\Http\Controllers;

use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Providers\LinkedInProvider;
use App\Modules\Social\Providers\ProviderException;
use App\Modules\Social\Services\AccountConnection;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LinkedInAuthController
{
    public function __construct(private readonly TenantContext $tenant, private readonly LinkedInProvider $provider) {}

    public function start(Request $request): JsonResponse
    {
        abort_unless($this->provider->configured(), 404);

        $data = $request->validate([
            'brand_id' => ['sometimes', 'nullable', 'string', Rule::exists('brands', 'id')
                ->where('workspace_id', $this->tenant->workspace()->id)->whereNull('deleted_at')],
            'consent' => ['required', 'accepted'],
        ]);

        $state = Str::random(40);
        Cache::put('linkedin-oauth:'.$state, [
            'user_id' => $request->user()->id,
            'organization_id' => $this->tenant->organization()->id,
            'workspace_id' => $this->tenant->workspace()->id,
            'brand_id' => $data['brand_id'] ?? null,
        ], now()->addMinutes(10));

        return new JsonResponse(['data' => ['url' => $this->provider->authorizeUrl($state)]]);
    }

    public function callback(Request $request, AccountConnection $connection): RedirectResponse
    {
        $back = fn (string $query) => redirect(config('socialhub.frontend_url').'/contas?rede=linkedin&'.$query);
        // O estado vale uma vez e só para quem iniciou.
        $state = Cache::pull('linkedin-oauth:'.$request->query('state'));
        $user = $request->user();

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
            $session = $this->provider->exchangeCode($request->query('code'));
            $account = SocialAccount::firstOrNew(['provider' => 'linkedin', 'external_id' => $session->externalId]);
            $isNew = ! $account->exists;
            $account->fill([
                'workspace_id' => $isNew ? $state['workspace_id'] : $account->workspace_id,
                'brand_id' => $state['brand_id'] ?? $account->brand_id,
                'auth_method' => 'oauth',
            ]);
            $connection->store($account, $session);
            Audit::record('account.connected', $user->id, $member->organization_id, $account);
        } catch (ProviderException $e) {
            report($e);

            return $back('meta=erro');
        } catch (ApiException $e) {
            report($e);

            return $back($e->errorCode === 'plan_limit_reached' ? 'meta=ok&contas=0&limite=1' : 'meta=erro');
        } finally {
            $this->tenant->clear();
        }

        return $back('meta=ok&contas=1');
    }
}
