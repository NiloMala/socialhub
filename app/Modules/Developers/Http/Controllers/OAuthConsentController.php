<?php

namespace App\Modules\Developers\Http\Controllers;

use App\Models\User;
use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Developers\Services\OAuthGrants;
use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Http\ApiException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Passport\Client;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use Laravel\Passport\Passport;

/** Telas que aparecem quando um agente (ChatGPT, Claude) pede para se conectar. */
class OAuthConsentController
{
    /** O que a pessoa pode marcar. Ler é o mínimo; aprovar posts e gerenciar marcas ficam de fora. */
    private const CHOICES = [
        'read' => [
            Permission::WorkspacesView, Permission::BrandsView, Permission::AccountsView, Permission::MediaView,
            Permission::PostsView, Permission::CampaignsView, Permission::AnalyticsView,
        ],
        'draft' => [Permission::PostsCreate],
        'campaigns' => [Permission::CampaignsManage],
        'schedule' => [Permission::PostsSchedule],
        'publish' => [Permission::PostsPublish],
    ];

    public static function screen(array $parameters): View
    {
        /** @var User $user */
        $user = $parameters['user'];
        /** @var Client $client */
        $client = $parameters['client'];

        return view('oauth.consent', [
            'client' => $client,
            'hosts' => collect($client->redirect_uris)->map(fn ($uri) => parse_url($uri, PHP_URL_HOST))->unique()->implode(', '),
            'user' => $user,
            'organizations' => self::organizations($user),
            'workspaces' => self::workspaces($user),
            'authToken' => $parameters['authToken'],
            'state' => $parameters['request']->query('state'),
        ]);
    }

    public function loginForm(): View
    {
        return view('oauth.login', ['google' => filled(config('services.google.client_id'))]);
    }

    public function login(Request $request): RedirectResponse
    {
        try {
            app(AuthController::class)->login($request);
        } catch (ThrottleRequestsException) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Muitas tentativas. Aguarde alguns minutos.']);
        }

        return redirect()->intended('/painel');
    }

    public function approve(Request $request, OAuthGrants $grants)
    {
        $pending = $request->session()->get('authRequest');

        // O pedido vive na sessão e só vale para o formulário que o mostrou.
        if (! $pending || ! hash_equals((string) $request->session()->get('authToken'), (string) $request->input('auth_token'))) {
            return response()->view('oauth.error', ['message' => 'Este pedido expirou. Volte ao seu agente e conecte de novo.'], 419);
        }

        $data = $request->validate([
            'workspace_ids' => ['required', 'array', 'min:1'],
            'workspace_ids.*' => ['string', 'distinct'],
            'allow' => ['sometimes', 'array'],
            'allow.*' => ['string', 'in:draft,campaigns,schedule,publish'],
        ]);
        $user = $request->user();
        // A organização vem dos workspaces escolhidos, e só vale o que a pessoa acessa.
        $chosen = self::workspaces($user)->whereIn('id', $data['workspace_ids'])->values();
        abort_unless($chosen->count() === count($data['workspace_ids']), 403);

        if ($chosen->pluck('organization_id')->unique()->count() > 1) {
            return back()->withErrors(['allow' => 'Marque workspaces de uma só organização por conexão.']);
        }

        $member = self::organizations($user)->firstWhere('organization_id', $chosen[0]->organization_id);

        $allow = ['read', ...($data['allow'] ?? [])];

        if (array_intersect(['schedule', 'publish'], $allow) && ! app(PlanLimits::class)->feature($member->organization_id, 'api_publish')) {
            return back()->withErrors(['allow' => 'No seu plano, o agente cria rascunhos. Agendar ou publicar por agente exige o plano Pro.']);
        }

        // Ninguém entrega a um agente mais do que o próprio papel permite.
        $permissions = array_values(array_filter(
            array_merge(...array_map(fn (string $choice) => self::CHOICES[$choice], $allow)),
            fn (Permission $p) => $member->role->can($p),
        ));

        $clientId = unserialize($pending)->getClient()->getIdentifier();
        $client = Passport::client()->newQuery()->findOrFail($clientId);

        try {
            $grants->grant($user, $member->organization, $chosen->pluck('id')->all(), $clientId, $client->name, $permissions);
        } catch (ApiException $e) {
            return back()->withErrors(['allow' => $e->getMessage()]);
        }

        return app()->call([app(ApproveAuthorizationController::class), 'approve']);
    }

    private static function workspaces(User $user)
    {
        $tenant = app(TenantContext::class);

        return self::organizations($user)->flatMap(fn (OrganizationMember $member) => $tenant->runFor(
            $member->organization,
            fn () => Workspace::query()->orderBy('name')->get()->filter(fn (Workspace $w) => $member->canAccessWorkspace($w->id))->values(),
        ));
    }

    /** Só organizações em que a pessoa pode criar chaves de acesso. */
    private static function organizations(User $user)
    {
        return OrganizationMember::with('organization')->where('user_id', $user->id)->get()
            ->filter(fn (OrganizationMember $m) => $m->role->can(Permission::DevelopersManage))
            ->values();
    }
}
