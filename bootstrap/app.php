<?php

use App\Modules\Analytics\Console\Collect;
use App\Modules\Automations\Console\RunDue;
use App\Modules\Billing\Console\BillingTick;
use App\Modules\Billing\Console\GrantAdmin;
use App\Modules\Billing\Http\Middleware\RequirePlatformAdmin;
use App\Modules\Developers\Console\DeliverDue;
use App\Modules\Developers\Http\Middleware\AskConsentEveryTime;
use App\Modules\Developers\Http\Middleware\AuthenticateApi;
use App\Modules\Posts\Console\PublishDue;
use App\Modules\Privacy\Console\PruneData;
use App\Modules\Social\Console\CheckBluesky;
use App\Modules\Social\Console\RefreshTokens;
use App\Modules\Tenancy\Http\Middleware\RequirePermission;
use App\Modules\Tenancy\Http\Middleware\ResolveOrganization;
use App\Modules\Tenancy\Http\Middleware\ResolveWorkspace;
use App\Support\Http\ApiException;
use App\Support\Http\ApiExceptionRenderer;
use App\Support\Http\AssignRequestId;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([CheckBluesky::class, PublishDue::class, DeliverDue::class, GrantAdmin::class, PruneData::class, RunDue::class, Collect::class, RefreshTokens::class, BillingTick::class])
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('billing:tick')->dailyAt('09:00');
        $schedule->command('data:prune')->daily();
        $schedule->command('passport:purge')->daily();
        $schedule->command('social:refresh-tokens')->daily();
        $schedule->command('analytics:collect')->everySixHours();
        $schedule->command('automations:run-due')->everyMinute()->withoutOverlapping(10);
        $schedule->command('posts:publish-due')->everyMinute()->withoutOverlapping(10);
        $schedule->command('webhooks:deliver-due')->everyMinute()->withoutOverlapping(10);
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignRequestId::class);
        // Atrás da Cloudflare: IP e protocolo reais vêm dos cabeçalhos dela, e só dela.
        $middleware->trustProxies(at: require __DIR__.'/../config/cloudflare.php');
        $middleware->statefulApi();
        // Quem chega para autorizar um agente volta para a autorização depois de entrar.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('oauth/*') ? '/oauth/entrar' : '/login');
        $middleware->web(append: [AskConsentEveryTime::class]);
        $middleware->alias([
            'organization' => ResolveOrganization::class,
            'platform-admin' => RequirePlatformAdmin::class,
            'api-or-session' => AuthenticateApi::class,
            'permission' => RequirePermission::class,
            'workspace' => ResolveWorkspace::class,
        ]);

        // A organização precisa estar ativa antes do route model binding,
        // senão os models isolados não podem ser carregados.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: ResolveOrganization::class,
        );
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: ResolveWorkspace::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'mcp') || $request->expectsJson(),
        );
        $exceptions->dontReport(ApiException::class);
        $exceptions->dontFlash(['app_password', 'bot_token']);
        $exceptions->render(fn (Throwable $e, Request $request) => (new ApiExceptionRenderer)($e, $request));
    })->create();
