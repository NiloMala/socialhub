<?php

namespace Tests\Feature\Social;

use App\Modules\Social\Models\ConnectionLink;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Notifications\ClientConnectedNotification;
use App\Modules\Tenancy\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Redes simuladas; nenhuma chamada externa. */
class ConnectionLinkTest extends TestCase
{
    use RefreshDatabase;

    private array $headers;

    private $owner;

    private $organization;

    private array $bluesky = ['identifier' => '@Loja.bsky.social', 'app_password' => 'abcd-efgh-ijkl-mnop'];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake([
            '*createSession' => Http::response([
                'did' => 'did:plc:loja', 'handle' => 'loja.bsky.social', 'accessJwt' => 'a', 'refreshJwt' => 'r',
                'didDoc' => ['service' => [['id' => '#atproto_pds', 'serviceEndpoint' => 'https://abc.us-east.host.bsky.network']]],
            ]),
            '*getProfile*' => Http::response(['displayName' => 'Loja']),
            '*/oauth/access_token*' => Http::response(['access_token' => 'short']),
            'https://graph.threads.com/access_token*' => Http::response(['access_token' => 'long']),
            '*/me?*' => Http::response(['id' => '10', 'username' => 'loja']),
            '*/10?*' => Http::response(['id' => '10', 'username' => 'loja']),
            '*/me/accounts*' => Http::response(['data' => [['id' => '100', 'name' => 'Loja Sol', 'access_token' => 'page-token']]]),
            '*/100?*' => Http::response(['id' => '100', 'username' => 'lojasol', 'instagram_business_account' => ['id' => '200', 'username' => 'loja.sol']]),
        ]);
        config([
            'services.threads.app_id' => '1', 'services.threads.app_secret' => 's',
            'services.meta.app_id' => '1', 'services.meta.app_secret' => 's', 'services.meta.config_id' => '2',
        ]);

        $this->owner = $this->makeUser();
        $this->organization = $this->makeOrganization($this->owner);
        $this->actingAs($this->owner);
        $this->headers = ['X-Organization-Id' => $this->organization->id];
        $this->headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $this->headers)->json('data.0.id');
    }

    private function link(array $data = []): array
    {
        $response = $this->postJson('/api/v1/connection-links', $data, $this->headers)->assertCreated();
        $url = $response->json('data.url');
        $this->assertStringContainsString($url, $response->json('data.message'));

        return ['id' => $response->json('data.id'), 'path' => parse_url($url, PHP_URL_PATH), 'token' => basename($url)];
    }

    /** O cliente não tem conta no sistema. */
    private function asClient(): void
    {
        $this->app['auth']->forgetGuards();
    }

    private function connectBluesky(string $path): TestResponse
    {
        return $this->post($path.'/bluesky/dados', $this->bluesky)->assertRedirect($path);
    }

    public function test_the_client_connects_without_an_account_and_the_team_is_told(): void
    {
        Notification::fake();
        $brand = $this->postJson('/api/v1/brands', ['name' => 'Loja Sol'], $this->headers)->json('data.id');
        $link = $this->link(['brand_id' => $brand]);
        $this->assertSame(hash('sha256', $link['token']), DB::table('connection_links')->value('token_hash'));
        $this->assertStringNotContainsString($link['token'], json_encode($this->getJson('/api/v1/connection-links', $this->headers)->json()));
        $this->asClient();

        $this->get($link['path'])->assertOk()->assertSee('Loja Sol')->assertSee('Em aprovação pela plataforma')
            ->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->connectBluesky($link['path']);
        $this->get($link['path'])->assertSee('Conectada')->assertSee('loja.bsky.social');
        $this->get($link['path'].'?fim=1')->assertSee('Tudo certo!');

        $account = SocialAccount::withoutGlobalScopes()->sole();
        $this->assertSame([$this->headers['X-Workspace-Id'], $brand, 'app_password'], [$account->workspace_id, $account->brand_id, $account->auth_method]);
        Notification::assertSentTo($this->owner, ClientConnectedNotification::class);

        // De novo: reconecta, sem duplicar.
        $this->connectBluesky($link['path']);
        $this->assertSame(1, SocialAccount::withoutGlobalScopes()->count());

        $this->actingAs($this->owner);
        $this->getJson('/api/v1/connection-links', $this->headers)->assertOk()
            ->assertJsonPath('data.0.connected_count', 1)
            ->assertJsonPath('data.0.events.0.type', 'opened')
            ->assertJsonPath('data.0.events.1.username', 'loja.bsky.social')
            ->assertJsonPath('data.0.events.2.type', 'reconnected');
        $this->getJson('/api/v1/notifications', $this->headers)->assertJsonPath('data.0.type', 'account.connected');
    }

    public function test_the_token_only_connects_accounts(): void
    {
        $link = $this->link();
        $this->asClient();
        $this->get($link['path'])->assertOk();

        foreach (['posts', 'media', 'brands', 'social-accounts', 'workspaces', 'connection-links', 'api-keys'] as $resource) {
            $this->getJson('/api/v1/'.$resource, $this->headers)->assertUnauthorized();
            $this->getJson('/api/v1/'.$resource, ['Authorization' => 'Bearer '.$link['token']] + $this->headers)->assertUnauthorized();
        }

        $this->postJson('/api/v1/posts', ['text' => 'x'], $this->headers)->assertUnauthorized();
    }

    public function test_only_the_chosen_and_released_networks_work(): void
    {
        $link = $this->link(['providers' => ['bluesky', 'threads', 'pinterest']]);
        $this->asClient();
        $this->get($link['path'])->assertDontSee('Telegram')->assertSee('Em breve');

        // Fora do link, em aprovação e em breve: volta para a página sem sair para a rede.
        foreach (['linkedin', 'threads', 'pinterest'] as $network) {
            $this->post($link['path'].'/'.$network)->assertRedirect($link['path']);
        }
        $this->post($link['path'].'/telegram/dados', ['identifier' => '@x', 'bot_token' => 'y'])->assertRedirect($link['path']);
        $this->assertSame(0, SocialAccount::withoutGlobalScopes()->count());
        Http::assertNothingSent();
    }

    public function test_expired_revoked_unknown_and_single_use(): void
    {
        $this->get('/conectar/'.str_repeat('a', 48))->assertNotFound()->assertSee('Link não encontrado');

        $expired = $this->link(['expires_in' => '24h']);
        $revoked = $this->link();
        $once = $this->link(['single_use' => true]);
        $this->deleteJson('/api/v1/connection-links/'.$revoked['id'], [], $this->headers)->assertNoContent();
        $this->asClient();

        $this->get($revoked['path'])->assertSee('não vale mais')->assertDontSee('Empresa');
        $this->post($revoked['path'].'/bluesky/dados', $this->bluesky)->assertRedirect($revoked['path']);
        $this->assertSame(0, SocialAccount::withoutGlobalScopes()->count());

        $this->travel(25)->hours();
        $this->get($expired['path'])->assertSee('Este link venceu')->assertDontSee('Empresa');

        $this->connectBluesky($once['path']);
        $this->get($once['path'])->assertSee('Tudo certo!');
        $this->flushSession();
        $this->get($once['path'])->assertSee('já foi usado')->assertDontSee('loja.bsky.social');
    }

    public function test_an_account_from_another_workspace_is_not_moved(): void
    {
        $first = $this->link();
        $other = $this->postJson('/api/v1/workspaces', ['name' => 'Outro'], $this->headers)->json('data.id');
        $headers = ['X-Workspace-Id' => $other] + $this->headers;
        $second = basename($this->postJson('/api/v1/connection-links', [], $headers)->json('data.url'));

        // A lista e a revogação ficam dentro do workspace.
        $this->getJson('/api/v1/connection-links', $headers)->assertJsonCount(1, 'data');
        $this->deleteJson('/api/v1/connection-links/'.$first['id'], [], $headers)->assertNotFound();
        $this->asClient();

        $this->connectBluesky($first['path']);
        $this->connectBluesky('/conectar/'.$second);
        $this->get('/conectar/'.$second)->assertSee('já está conectada')->assertDontSee('Outro');
        $this->assertSame($this->headers['X-Workspace-Id'], SocialAccount::withoutGlobalScopes()->sole()->workspace_id);
    }

    public function test_oauth_returns_only_to_the_browser_that_started(): void
    {
        config(['socialhub.connection_link.pending' => []]);
        $link = $this->link(['providers' => ['threads']]);
        $this->asClient();

        $state = $this->startOAuth($link['path'], 'threads');
        $this->get('/auth/threads/callback?code=abc&state='.$state)->assertRedirect($link['path']);
        $this->assertSame('loja', SocialAccount::withoutGlobalScopes()->sole()->username);
        // O estado vale uma vez.
        $this->get('/auth/threads/callback?code=abc&state='.$state)->assertRedirectContains('meta=erro');

        $state = $this->startOAuth($link['path'], 'threads');
        $this->flushSession();
        $this->get('/auth/threads/callback?code=abc&state='.$state)->assertForbidden();

        // Link revogado no meio do caminho não conecta.
        $state = $this->startOAuth($link['path'], 'threads');
        ConnectionLink::withoutGlobalScopes()->update(['revoked_at' => now()]);
        SocialAccount::withoutGlobalScopes()->delete();
        $this->get('/auth/threads/callback?code=abc&state='.$state)->assertRedirect($link['path']);
        $this->assertSame(0, SocialAccount::withoutGlobalScopes()->count());
    }

    public function test_meta_connects_only_the_networks_of_the_link(): void
    {
        config(['socialhub.connection_link.pending' => []]);
        $link = $this->link(['providers' => ['facebook']]);
        $this->asClient();

        $state = $this->startOAuth($link['path'], 'facebook');
        $this->get('/auth/meta/callback?code=abc&state='.$state)->assertRedirect($link['path']);

        $this->assertSame(['facebook'], SocialAccount::withoutGlobalScopes()->pluck('provider')->all());
    }

    public function test_permission_and_available_network_are_required(): void
    {
        $this->postJson('/api/v1/connection-links', ['providers' => ['instagram', 'pinterest']], $this->headers)
            ->assertUnprocessable()->assertJsonPath('error.code', 'no_network_available');

        $this->actingAs($this->addMember($this->organization, Role::Analyst));
        $this->getJson('/api/v1/connection-links', $this->headers)->assertForbidden();
        $this->postJson('/api/v1/connection-links', [], $this->headers)->assertForbidden();
    }

    private function startOAuth(string $path, string $network): string
    {
        parse_str(parse_url($this->post($path.'/'.$network)->assertRedirect()->headers->get('Location'), PHP_URL_QUERY), $query);

        return $query['state'];
    }
}
