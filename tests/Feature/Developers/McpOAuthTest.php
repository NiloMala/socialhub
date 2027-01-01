<?php

namespace Tests\Feature\Developers;

use App\Modules\Developers\Models\ApiKey;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use Tests\TestCase;

class McpOAuthTest extends TestCase
{
    use RefreshDatabase;

    private const REDIRECT = 'https://chatgpt.com/connector/oauth/abc';

    private $owner;

    private $organization;

    private string $verifier;

    protected function setUp(): void
    {
        parent::setUp();
        $keys = storage_path('framework/testing/oauth');
        is_dir($keys) || mkdir($keys, 0700, true);
        Passport::loadKeysFrom($keys);
        is_file("{$keys}/oauth-private.key") || Artisan::call('passport:keys');
        $this->owner = $this->makeUser();
        $this->organization = $this->makeOrganization($this->owner);
        $this->verifier = Str::random(64);
    }

    private function register(string $redirect = self::REDIRECT)
    {
        return $this->postJson('/oauth/register', ['client_name' => 'ChatGPT', 'redirect_uris' => [$redirect]]);
    }

    private function authorizeUrl(string $client): string
    {
        return '/oauth/authorize?'.http_build_query([
            'response_type' => 'code', 'client_id' => $client, 'redirect_uri' => self::REDIRECT, 'state' => 'xyz',
            'scope' => 'mcp:use', 'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $this->verifier, true)), '+/', '-_'), '='),
        ]);
    }

    /** Fluxo completo, como o ChatGPT faz: cadastro, tela, autorização e troca do código. */
    private function connect(array $allow, ?object $user = null, ?object $organization = null, ?string $client = null): array
    {
        $client ??= $this->register()->assertCreated()->json('client_id');
        $this->actingAs($user ?? $this->owner, 'web');
        $this->get($this->authorizeUrl($client))->assertOk()->assertSee('quer acessar sua conta')->assertSee('chatgpt.com');
        $location = $this->post('/oauth/consentir', [
            'auth_token' => session('authToken'), 'workspace_ids' => [$this->workspaceOf($organization ?? $this->organization)], 'allow' => $allow,
        ])->assertRedirect()->headers->get('Location');
        parse_str(parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('xyz', $query['state']);

        $this->outside();
        $token = $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code', 'client_id' => $client, 'redirect_uri' => self::REDIRECT,
            'code' => $query['code'], 'code_verifier' => $this->verifier,
        ])->assertOk()->json();

        return [$client, $token['access_token'], $token['refresh_token']];
    }

    private function workspaceOf(object $organization): string
    {
        return Workspace::withoutGlobalScopes()->where('organization_id', $organization->id)->value('id');
    }

    /** Sem sessão de navegador, como um servidor de fora. */
    private function outside(): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->flushHeaders();
        app(TenantContext::class)->clear();
    }

    private function tool(string $token, string $name, array $arguments = [])
    {
        $this->outside();

        return $this->withToken($token)->postJson('/mcp', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
            'params' => ['name' => $name, 'arguments' => (object) $arguments],
        ], ['Accept' => 'application/json, text/event-stream']);
    }

    public function test_discovery_points_to_the_login_and_registration(): void
    {
        $header = $this->postJson('/mcp', [])->assertUnauthorized()->headers->get('WWW-Authenticate');
        $this->assertStringContainsString('/.well-known/oauth-protected-resource/mcp', $header);

        $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertOk()->assertJsonPath('resource', url('/mcp'));
        $this->getJson('/.well-known/oauth-authorization-server')->assertOk()
            ->assertJsonPath('code_challenge_methods_supported', ['S256'])
            ->assertJsonPath('registration_endpoint', url('/oauth/register'));
    }

    public function test_only_known_destinations_can_register(): void
    {
        $this->register('https://chatgpt.com.atacante.example/cb')->assertStatus(400)->assertJsonPath('error', 'invalid_redirect_uri');
        $this->register('https://atacante.example/cb')->assertStatus(400);
    }

    public function test_gemini_can_register_but_other_google_redirects_cannot(): void
    {
        $uris = [];
        foreach (['oauth-redirect', 'oauth-redirect-sandbox', 'oauth-redirect-test'] as $host) {
            foreach (['r', 'a'] as $path) {
                $uris[] = "https://{$host}.googleusercontent.com/{$path}/user_bound_custom-mcp-52daa21ec0e9";
            }
        }
        $this->postJson('/oauth/register', ['client_name' => 'Gemini', 'redirect_uris' => $uris])->assertCreated();

        $this->register('https://oauth-redirect.googleusercontent.com/r/projeto-de-outra-pessoa')->assertStatus(400);
        $this->register('https://oauth-redirect.googleusercontent.com/r/user_bound_custom-mcp-1/../projeto')->assertStatus(400);
    }

    public function test_a_guest_is_sent_to_the_login_and_comes_back(): void
    {
        $url = $this->authorizeUrl($this->register()->json('client_id'));
        $this->get($url)->assertRedirect('/oauth/entrar');
        $this->get('/oauth/entrar')->assertOk()->assertSee('conectar o seu agente');

        $user = $this->makeUser(['password' => 'SenhaForte123']);
        $back = $this->post('/oauth/entrar', ['email' => $user->email, 'password' => 'SenhaForte123'])->assertRedirect()->headers->get('Location');
        $this->assertStringContainsString('/oauth/authorize?', $back);
    }

    public function test_the_agent_reads_and_drafts_but_cannot_publish_by_default(): void
    {
        [, $token] = $this->connect(['draft']);

        $this->tool($token, 'list_workspaces')->assertOk()->assertJsonPath('result.isError', false);
        $workspace = json_decode($this->tool($token, 'list_workspaces')->json('result.content.0.text'), true)['data'][0]['id'];

        $account = SocialAccount::withoutEvents(fn () => SocialAccount::forceCreate([
            'organization_id' => $this->organization->id, 'workspace_id' => $workspace, 'provider' => 'bluesky',
            'external_id' => 'did:1', 'username' => 'loja', 'auth_method' => 'app_password', 'status' => 'connected', 'connected_at' => now(),
        ]));
        $post = $this->tool($token, 'create_post', ['workspace_id' => $workspace, 'text' => 'Olá', 'targets' => [['account_id' => $account->id]]]);
        $post->assertJsonPath('result.isError', false);
        $id = json_decode($post->json('result.content.0.text'), true)['data']['id'];
        $this->assertStringEndsNotWith('(login)', (string) json_decode($post->json('result.content.0.text'), true)['data']['agent_name']);
        $this->assertNotEmpty(json_decode($post->json('result.content.0.text'), true)['data']['agent_name']);
        $this->tool($token, 'publish_post', ['workspace_id' => $workspace, 'post_id' => $id])->assertJsonPath('result.isError', true);

        $key = ApiKey::query()->withoutGlobalScopes()->sole();
        $this->assertSame($this->organization->id, $key->organization_id);
        $this->assertNotContains('posts.publish', $key->scopes);
        $this->assertNotContains('posts.approve', $key->scopes);
    }

    public function test_a_post_shows_which_agent_created_it(): void
    {
        $key = new ApiKey(['name' => 'ChatGPT (login)']);
        $this->assertSame('ChatGPT', $key->agentName());

        $gemini = new ApiKey(['name' => 'Google (login)']);
        $gemini->oauth_client_id = 'qualquer';
        $this->assertSame('Gemini', $gemini->agentName());

        $this->assertSame('Muse', (new ApiKey(['name' => 'Muse']))->agentName());
    }

    public function test_the_token_does_not_open_the_rest_api(): void
    {
        [, $token] = $this->connect(['draft']);
        $this->outside();

        $this->withToken($token)->getJson('/api/v1/workspaces', ['X-Organization-Id' => $this->organization->id])->assertUnauthorized();
    }

    public function test_revoking_in_the_panel_cuts_the_access(): void
    {
        [$client, $token, $refresh] = $this->connect(['draft']);
        $key = ApiKey::query()->withoutGlobalScopes()->sole();

        $this->outside();
        $this->actingAs($this->owner, 'web');
        $this->deleteJson("/api/v1/api-keys/{$key->id}", [], ['X-Organization-Id' => $this->organization->id])->assertNoContent();

        $this->tool($token, 'list_workspaces')->assertUnauthorized();
        $this->outside();
        $this->postJson('/oauth/token', ['grant_type' => 'refresh_token', 'client_id' => $client, 'refresh_token' => $refresh])
            ->assertStatus(400);
    }

    public function test_connecting_again_asks_again_and_replaces_the_permission(): void
    {
        [$client] = $this->connect(['draft']);
        $this->outside();
        [, $token] = $this->connect([], client: $client); // a tela aparece de novo, mesmo com token ativo

        $keys = ApiKey::query()->withoutGlobalScopes()->whereNull('revoked_at')->get();
        $this->assertCount(1, $keys);
        $this->assertNotContains('posts.create', $keys->first()->scopes);
        $this->tool($token, 'list_workspaces')->assertOk();
    }

    public function test_nobody_connects_an_agent_to_another_organization_or_without_permission(): void
    {
        $other = $this->makeOrganization($this->makeUser(), 'Outra');
        $member = $this->addMember($this->organization, Role::Editor);
        $client = $this->register()->json('client_id');

        foreach ([[$this->owner, $other], [$member, $this->organization]] as [$user, $organization]) {
            $this->outside();
            $this->actingAs($user, 'web');
            $this->get($this->authorizeUrl($client))->assertOk();
            $this->post('/oauth/consentir', ['auth_token' => session('authToken'), 'workspace_ids' => [$this->workspaceOf($organization)]])->assertForbidden();
        }

        $this->assertSame(0, ApiKey::query()->withoutGlobalScopes()->count());
    }

    public function test_a_forged_consent_is_refused(): void
    {
        $this->actingAs($this->owner, 'web');
        $this->get($this->authorizeUrl($this->register()->json('client_id')))->assertOk();

        $this->post('/oauth/consentir', ['auth_token' => 'errado', 'workspace_ids' => [$this->workspaceOf($this->organization)]])->assertStatus(419);
        $this->assertSame(0, ApiKey::query()->withoutGlobalScopes()->count());
    }
}
