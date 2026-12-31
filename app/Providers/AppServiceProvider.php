<?php

namespace App\Providers;

use App\Modules\Ai\Services\ClaudeTextGenerator;
use App\Modules\Ai\Services\TextGenerator;
use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Brands\Models\Brand;
use App\Modules\Developers\Http\Controllers\AgentRegisterController;
use App\Modules\Developers\Http\Controllers\OAuthConsentController;
use App\Modules\Developers\Models\ApiKey;
use App\Modules\Developers\Services\Webhooks;
use App\Modules\Insights\Listeners\NotifyPostResult;
use App\Modules\Posts\Events\PostFinished;
use App\Modules\Posts\Models\PostEvent;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Antes das rotas do Passport serem registradas: o fluxo por dispositivo não é usado.
        Passport::$deviceCodeGrantEnabled = false;
        $this->app->scoped(TenantContext::class);
        $this->app->bind(TextGenerator::class, ClaudeTextGenerator::class);
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Event::listen(PostFinished::class, NotifyPostResult::class);
        Auth::viaRequest('api-key', fn () => null);
        $this->enforcePlanLimits();
        $this->configureOAuth();
        PostEvent::created(function (PostEvent $event) {
            if (in_array($event->type, ['created', 'approved', 'scheduled'], true)) {
                app(Webhooks::class)->emit($event->organization_id, "post.{$event->type}", ['post_id' => $event->post_id]);
            }
        });
        Event::listen(PostFinished::class, function (PostFinished $finished) {
            $post = $finished->post;
            app(Webhooks::class)->emit($post->organization_id, $post->status === 'failed' ? 'post.failed' : 'post.published', [
                'post_id' => $post->id, 'status' => $post->status,
            ]);
        });

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        $by = fn (Request $request) => $request->user()?->getAuthIdentifier() ?? $request->ip();

        // O painel faz várias chamadas por tela; chaves de API mantêm o limite menor.
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute($r->bearerToken() ? 120 : 300)->by('api:'.$by($r)));
        RateLimiter::for('register', fn (Request $r) => Limit::perHour(10)->by('register:'.$r->ip()));
        RateLimiter::for('password', fn (Request $r) => Limit::perMinute(5)->by('password:'.$r->ip()));
        RateLimiter::for('verification', fn (Request $r) => Limit::perMinute(3)->by('verification:'.$by($r)));
        RateLimiter::for('invitations', fn (Request $r) => Limit::perHour(30)->by('invitations:'.$by($r)));
        RateLimiter::for('invitation-token', fn (Request $r) => Limit::perMinute(10)->by('invitation-token:'.$r->ip()));
        RateLimiter::for('social-connect', fn (Request $r) => Limit::perMinutes(10, 10)->by('social-connect:'.$by($r)));
        RateLimiter::for('uploads', fn (Request $r) => Limit::perMinute(60)->by('uploads:'.$by($r)));
        RateLimiter::for('ai', fn (Request $r) => Limit::perMinute(10)->by('ai:'.$by($r)));
        RateLimiter::for('organizations', fn (Request $r) => Limit::perHour(10)->by('organizations:'.$by($r)));
    }

    /** OAuth para agentes do MCP: código com PKCE; a permissão é a escolhida na tela de autorização. */
    private function configureOAuth(): void
    {
        $this->app->bind(OAuthRegisterController::class, AgentRegisterController::class);
        Passport::tokensExpireIn(now()->addDay());
        Passport::refreshTokensExpireIn(now()->addDays(60));
        Passport::authorizationView(fn (array $parameters) => OAuthConsentController::screen($parameters));
    }

    /** Limites valem na gravação, então cobrem painel, API, MCP e importação. */
    private function enforcePlanLimits(): void
    {
        $limited = [
            Workspace::class => 'workspaces', Brand::class => 'brands', SocialAccount::class => 'social_accounts',
            Invitation::class => 'members', ApiKey::class => 'api_keys',
        ];

        foreach ($limited as $model => $limit) {
            // Roda antes de o trait preencher organization_id, por isso o contexto como reserva.
            $model::creating(fn ($record) => app(PlanLimits::class)->assertCanCreate(
                $record->getAttributes()['organization_id'] ?? app(TenantContext::class)->organization()->id,
                $limit,
            ));
        }
    }
}
