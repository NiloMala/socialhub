<?php

namespace App\Modules\Social\Http\Controllers;

use App\Modules\Brands\Models\Brand;
use App\Modules\Social\Models\ConnectionLink;
use App\Modules\Social\Models\ConnectionLinkEvent;
use App\Modules\Social\Providers\ConnectsByOAuth;
use App\Modules\Social\Providers\MetaGraph;
use App\Modules\Social\Providers\ProviderException;
use App\Modules\Social\Services\ConnectionLinks;
use App\Modules\Social\Services\MetaConnector;
use App\Modules\Social\Services\ProviderRegistry;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Http\ApiException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** A página que o cliente abre. O token do endereço só permite conectar contas. */
class PublicConnectionController
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly ConnectionLinks $links,
        private readonly ProviderRegistry $providers,
    ) {}

    public function show(Request $request, string $token): Response
    {
        $link = $this->links->find($token);

        if (! $link) {
            return $this->page(['state' => 'unknown'], 404);
        }

        $state = $this->links->state($link);
        $mine = $request->session()->has('connect.token.'.$link->id);

        // Quem acabou de usar um link de uso único ainda vê a confirmação.
        if ($state !== 'ok' && ! ($state === 'used' && $mine)) {
            return $this->page(['state' => $state]);
        }

        return $this->links->within($link, function () use ($request, $link, $token, $state) {
            $this->opened($request, $link, $token);

            $organization = $this->tenant->organization();
            $brand = $link->brand_id ? Brand::with('kit')->find($link->brand_id) : null;
            $logo = $brand?->kit?->logo_media_id;
            $accounts = $link->events()->where('type', '!=', ConnectionLinkEvent::OPENED)->get()
                ->groupBy('provider')->map(fn ($events) => $events->pluck('username')->unique()->values()->all());

            return $this->page([
                'state' => 'ok',
                'token' => $token,
                'done' => $state === 'used' || $request->boolean('fim'),
                'company' => $brand?->name ?? $organization->name,
                'logo' => $logo
                    ? URL::temporarySignedRoute('media.file', now()->addHour(), ['id' => $logo, 'variant' => 'original'], absolute: false)
                    : null,
                'accounts' => $accounts,
                'networks' => collect($link->providers)->map(fn ($key) => [
                    'key' => $key, 'name' => ConnectionLinks::NETWORKS[$key], 'status' => $this->links->status($key),
                ])->all(),
            ]);
        });
    }

    /** Leva o cliente ao site da rede para autorizar. */
    public function start(Request $request, string $token, string $network): RedirectResponse
    {
        $link = $this->usable($token, $network);

        if (! $link || in_array($network, ConnectionLinks::SECRET, true)) {
            return redirect('/conectar/'.$token);
        }

        $meta = in_array($network, ConnectionLinks::META, true);
        $state = Str::random(40);
        $nonce = $request->session()->get('connect.nonce') ?? Str::random(40);
        $request->session()->put(['connect.nonce' => $nonce, 'connect.token.'.$link->id => Crypt::encryptString($token)]);
        Cache::put(($meta ? 'meta' : $network).'-oauth:'.$state, ['link_id' => $link->id, 'nonce' => $nonce], now()->addMinutes(10));

        if ($meta) {
            return redirect()->away(MetaAuthController::authorizeUrl($state));
        }

        $provider = $this->providers->get($network);
        assert($provider instanceof ConnectsByOAuth);

        return redirect()->away($provider->authorizeUrl($state));
    }

    /** Bluesky (senha de app) e Telegram (token do bot). */
    public function secret(Request $request, string $token, string $network): RedirectResponse
    {
        $link = $this->usable($token, $network);
        $back = redirect('/conectar/'.$token);

        if (! $link || ! in_array($network, ConnectionLinks::SECRET, true)) {
            return $back;
        }

        [$field, , $rules] = SocialAccountController::SECRETS[$network];
        // Validação à mão: os campos secretos nunca voltam pela sessão.
        $input = $request->only('identifier', $field);
        $input['identifier'] = ltrim(Str::lower(trim((string) ($input['identifier'] ?? ''))), '@');
        $validator = Validator::make($input, ['identifier' => ['required', 'string', 'max:253'], $field => $rules]);

        if ($validator->fails()) {
            return $back->with('problem', 'Confira os dados do '.ConnectionLinks::NETWORKS[$network].' e tente de novo.');
        }

        $request->session()->put('connect.token.'.$link->id, Crypt::encryptString($token));

        try {
            $result = $this->links->within($link, function () use ($link, $network, $input, $field) {
                $session = $this->providers->get($network)->connect($input['identifier'], $input[$field]);
                $result = $this->links->connect($link, $network, $session);

                if ($result !== 'elsewhere') {
                    $this->links->consume($link);
                }

                return $result;
            });
        } catch (ProviderException|ApiException $e) {
            return $back->with('problem', $this->explain($e));
        }

        return $this->answer($back, $result);
    }

    /** Volta do site da rede. Chamado pelos controladores de retorno quando o estado é de um link. */
    public function oauthReturn(Request $request, array $state, string $network): RedirectResponse|Response
    {
        $link = $this->tenant->withoutTenant(fn () => ConnectionLink::find($state['link_id']));
        $nonce = (string) $request->session()->get('connect.nonce');
        $encrypted = $link ? $request->session()->get('connect.token.'.$link->id) : null;

        // Só volta no mesmo navegador que começou.
        if (! $link || ! $encrypted || ! hash_equals($state['nonce'], $nonce)) {
            return $this->page(['state' => 'lost'], 403);
        }

        $back = redirect('/conectar/'.Crypt::decryptString($encrypted));
        $code = $request->query('code');

        if ($this->links->state($link) !== 'ok') {
            return $back;
        }

        if (! is_string($code)) {
            return $back->with('problem', 'A autorização foi cancelada. Nada foi conectado.');
        }

        $allowed = array_values(array_filter(
            $network === 'meta' ? array_intersect(ConnectionLinks::META, $link->providers) : array_intersect([$network], $link->providers),
            fn ($key) => $this->links->status($key) === 'available',
        ));

        if (! $allowed) {
            return $back;
        }

        try {
            return $this->links->within($link, function () use ($link, $network, $code, $back, $allowed) {
                if ($network === 'meta') {
                    $graph = app(MetaGraph::class);
                    $userToken = $graph->exchangeCode($code, config('services.meta.redirect'));
                    $result = app(MetaConnector::class)->connectAll(
                        $userToken, $link->workspace_id, $link->brand_id, $link->created_by, $allowed,
                        fn ($account, $again) => $this->links->record($link, $account, $again),
                    );

                    if ($result['connected'] > 0) {
                        $this->links->consume($link);

                        return $back->with('notice', 'Pronto! Conta conectada.');
                    }

                    return $back->with('problem', match (true) {
                        $result['limited'] => 'O limite de contas foi atingido. Avise quem enviou o link.',
                        $result['elsewhere'] > 0 => 'Essa conta já está conectada. Fale com quem enviou o link.',
                        default => 'Nenhuma Página foi autorizada. Tente de novo e marque a sua Página.',
                    });
                }

                $provider = $this->providers->get($network);
                assert($provider instanceof ConnectsByOAuth);
                $result = $this->links->connect($link, $network, $provider->exchangeCode($code));

                if ($result !== 'elsewhere') {
                    $this->links->consume($link);
                }

                return $this->answer($back, $result);
            });
        } catch (ProviderException|ApiException $e) {
            report($e);

            return $back->with('problem', $this->explain($e));
        }
    }

    private function usable(string $token, string $network): ?ConnectionLink
    {
        $link = $this->links->find($token);

        return $link && $this->links->state($link) === 'ok' && in_array($network, $link->providers, true)
            && $this->links->status($network) === 'available' ? $link : null;
    }

    private function answer(RedirectResponse $back, string $result): RedirectResponse
    {
        return match ($result) {
            'elsewhere' => $back->with('problem', 'Essa conta já está conectada. Fale com quem enviou o link.'),
            'reconnected' => $back->with('notice', 'Essa conta já estava aqui e foi reconectada.'),
            default => $back->with('notice', 'Pronto! Conta conectada.'),
        };
    }

    /** Nada sobre plano, assinatura ou a organização aparece para o cliente. */
    private function explain(ProviderException|ApiException $e): string
    {
        return match (true) {
            $e instanceof ProviderException => $e->getMessage(),
            $e->errorCode === 'plan_limit_reached' => 'O limite de contas foi atingido. Avise quem enviou o link.',
            default => 'Não foi possível conectar agora. Avise quem enviou o link.',
        };
    }

    private function opened(Request $request, ConnectionLink $link, string $token): void
    {
        if ($request->session()->has('connect.token.'.$link->id)) {
            return;
        }

        $request->session()->put('connect.token.'.$link->id, Crypt::encryptString($token));
        $link->events()->create(['type' => ConnectionLinkEvent::OPENED]);

        if (! $link->opened_at) {
            $link->update(['opened_at' => now()]);
        }
    }

    private function page(array $data, int $status = 200): Response
    {
        return response()->view('connect.show', $data, $status)->withHeaders([
            'Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow',
            'X-Frame-Options' => 'DENY',
        ]);
    }
}
