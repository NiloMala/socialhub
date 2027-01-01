<?php

namespace Tests\Feature\Developers;

use App\Modules\Developers\Services\HostResolver;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeveloperAccessTest extends TestCase
{
    use RefreshDatabase;

    private array $headers;

    private string $workspace;

    private $owner;

    private $organization;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->app->instance(HostResolver::class, new class extends HostResolver
        {
            public function resolve(string $host): array
            {
                return [['publico.example' => '93.184.215.14', 'interno.example' => '10.0.0.5'][$host] ?? $host];
            }
        });

        $this->owner = $this->makeUser();
        $this->organization = $this->makeOrganization($this->owner);
        $this->actingAs($this->owner);
        $this->headers = ['X-Organization-Id' => $this->organization->id];
        $this->workspace = $this->getJson('/api/v1/workspaces', $this->headers)->json('data.0.id');
    }

    private function createKey(array $scopes): string
    {
        return $this->postJson('/api/v1/api-keys', ['workspace_id' => $this->headers['X-Workspace-Id'] ?? Workspace::withoutGlobalScopes()->where('organization_id', $this->headers['X-Organization-Id'])->value('id'), 'name' => 'n8n', 'scopes' => $scopes], $this->headers)
            ->assertCreated()->json('data.token');
    }

    /** Requisição externa: sem sessão e sem origem de navegador. */
    private function external(string $token): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->flushHeaders();

        return $this->withToken($token)->withHeader('X-Workspace-Id', $this->workspace);
    }

    public function test_a_key_cannot_publish_to_youtube(): void
    {
        $channel = SocialAccount::withoutEvents(fn () => SocialAccount::forceCreate([
            'organization_id' => $this->organization->id, 'workspace_id' => $this->workspace, 'provider' => 'youtube',
            'external_id' => 'UC1', 'username' => '@loja', 'auth_method' => 'oauth', 'status' => 'connected', 'connected_at' => now(),
        ]));
        $token = $this->createKey(['posts.view', 'posts.create', 'posts.publish']);
        $at = ['scheduled_at' => now()->addDay()->toIso8601String()];

        $id = $this->external($token)->postJson('/api/v1/posts', ['text' => 'Vídeo', 'targets' => [['account_id' => $channel->id]]])
            ->assertCreated()->json('data.id');
        foreach (['publish' => [], 'schedule' => $at] as $action => $body) {
            $this->external($token)->postJson("/api/v1/posts/{$id}/{$action}", $body)
                ->assertForbidden()->assertJsonPath('error.code', 'human_approval_required');
        }
        $csv = UploadedFile::fake()->createWithContent('p.csv', "scheduled_at,text\n2030-01-01 10:00,Oi\n");
        $this->external($token)->post('/api/v1/posts/import', ['file' => $csv, 'account_ids' => [$channel->id]], ['Accept' => 'application/json'])
            ->assertForbidden();

        // A pessoa logada passa pelo bloqueio; aqui só falta o vídeo.
        $this->actingAs($this->owner);
        $this->app['auth']->shouldUse('web');
        $this->flushHeaders()->withHeader('Origin', 'http://localhost:5173')
            ->postJson("/api/v1/posts/{$id}/publish", [], $this->headers + ['X-Workspace-Id' => $this->workspace])
            ->assertUnprocessable()->assertJsonPath('error.code', 'post_invalid');
    }

    public function test_key_is_limited_to_its_scopes_and_organization(): void
    {
        $token = $this->createKey(['workspaces.view', 'brands.view']);
        $this->assertDatabaseMissing('api_keys', ['token_hash' => $token]);

        $this->external($token)->getJson('/api/v1/brands')->assertOk();
        $this->external($token)->postJson('/api/v1/brands', ['name' => 'X'])->assertForbidden();
        // Rotas do painel não aceitam chave.
        $this->external($token)->getJson('/api/v1/members')->assertUnauthorized();
        $this->external($token)->getJson('/api/v1/api-keys')->assertUnauthorized();
        $this->external($token.'x')->getJson('/api/v1/brands')->assertUnauthorized();

        $other = $this->makeOrganization($this->makeUser(), 'Outra');
        $this->external($token)->getJson('/api/v1/brands', ['X-Organization-Id' => $other->id])->assertNotFound();

        $this->actingAs($this->owner);
        $this->app['auth']->shouldUse('web');
        $this->flushHeaders()->withHeader('Origin', 'http://localhost:5173');
        $id = $this->getJson('/api/v1/api-keys', $this->headers)->json('data.0.id');
        $this->deleteJson("/api/v1/api-keys/{$id}", [], $this->headers)->assertNoContent();
        $this->external($token)->getJson('/api/v1/brands')->assertUnauthorized();
    }

    public function test_key_with_brand_scope_organizes_brands_but_not_accounts(): void
    {
        $account = SocialAccount::withoutEvents(fn () => SocialAccount::forceCreate([
            'organization_id' => $this->organization->id, 'workspace_id' => $this->workspace, 'provider' => 'bluesky',
            'external_id' => 'did:x', 'username' => 'loja.bsky.social', 'auth_method' => 'app_password', 'status' => 'connected', 'connected_at' => now(),
        ]));
        $token = $this->createKey(['accounts.view', 'brands.view', 'brands.manage']);

        $brand = $this->external($token)->postJson('/api/v1/brands', ['name' => 'Loja Sol'])->assertCreated()->json('data.id');
        $this->external($token)->putJson("/api/v1/social-accounts/{$account->id}/brand", ['brand_id' => $brand])
            ->assertOk()->assertJsonPath('data.brand_id', $brand);
        $this->external($token)->deleteJson("/api/v1/social-accounts/{$account->id}")->assertForbidden();

        $limited = $this->createKeyAs(['accounts.view']);
        $this->external($limited)->putJson("/api/v1/social-accounts/{$account->id}/brand", ['brand_id' => null])->assertForbidden();
    }

    private function createKeyAs(array $scopes): string
    {
        $this->actingAs($this->owner);
        $this->app['auth']->shouldUse('web');
        $this->flushHeaders()->withHeader('Origin', 'http://localhost:5173');

        return $this->createKey($scopes);
    }

    public function test_nobody_grants_more_than_their_role(): void
    {
        $this->actingAs($this->addMember($this->organization, Role::Editor));
        $this->postJson('/api/v1/api-keys', ['workspace_id' => $this->headers['X-Workspace-Id'] ?? Workspace::withoutGlobalScopes()->where('organization_id', $this->headers['X-Organization-Id'])->value('id'), 'name' => 'a', 'scopes' => ['posts.view']], $this->headers)->assertForbidden();

        $this->actingAs($this->addMember($this->organization, Role::Admin));
        $this->postJson('/api/v1/api-keys', ['workspace_id' => $this->headers['X-Workspace-Id'] ?? Workspace::withoutGlobalScopes()->where('organization_id', $this->headers['X-Organization-Id'])->value('id'), 'name' => 'a', 'scopes' => ['members.manage']], $this->headers)
            ->assertStatus(422);
    }

    public function test_idempotency_key_does_not_duplicate(): void
    {
        $token = $this->createKey(['brands.view', 'brands.manage']);
        $send = fn (string $name) => $this->external($token)
            ->postJson('/api/v1/brands', ['name' => $name], ['Idempotency-Key' => 'abc']);

        $first = $send('Sol')->assertCreated()->json('data.id');
        $send('Sol')->assertCreated()->assertHeader('Idempotent-Replayed', 'true')->assertJsonPath('data.id', $first);
        $send('Lua')->assertStatus(422)->assertJsonPath('error.code', 'idempotency_mismatch');
        $this->assertDatabaseCount('brands', 1);
    }

    public function test_mcp_uses_the_same_rules_as_the_api(): void
    {
        $token = $this->createKey(['workspaces.view', 'brands.view', 'posts.view']);
        $rpc = function (string $method, array $params = []) use ($token) {
            return $this->external($token)->postJson('/mcp', [
                'jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params,
            ], ['Accept' => 'application/json, text/event-stream']);
        };

        $this->assertContains('publish_post', array_column($rpc('tools/list')->assertOk()->json('result.tools'), 'name'));
        $result = $rpc('tools/call', ['name' => 'list_workspaces', 'arguments' => (object) []])->assertOk();
        $this->assertStringContainsString($this->workspace, $result->json('result.content.0.text'));

        // Sem o escopo posts.create a ferramenta falha como a API falharia.
        $denied = $rpc('tools/call', ['name' => 'create_post', 'arguments' => ['workspace_id' => $this->workspace, 'text' => 'oi']]);
        $this->assertTrue($denied->json('result.isError'));
        $this->assertDatabaseCount('posts', 0);

        $traversal = $rpc('tools/call', ['name' => 'get_post', 'arguments' => ['workspace_id' => $this->workspace, 'post_id' => '../members']]);
        $this->assertTrue($traversal->json('result.isError'));

        $this->external('invalido')->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();
        $this->flushHeaders()->post('/mcp')->assertUnauthorized();
    }

    public function test_webhooks_are_signed_and_block_private_addresses(): void
    {
        foreach (['https://interno.example/x', 'https://127.0.0.1/x', 'https://169.254.169.254/x', 'http://publico.example/x'] as $url) {
            $this->postJson('/api/v1/webhooks', ['url' => $url, 'events' => ['post.created']], $this->headers)->assertStatus(422);
        }

        $status = 500;
        $received = [];
        Http::fake(function ($request) use (&$status, &$received) {
            $received[] = $request;

            return Http::response('', $status);
        });

        $secret = $this->postJson('/api/v1/webhooks', ['url' => 'https://publico.example/hook', 'events' => ['post.created']], $this->headers)
            ->assertCreated()->json('data.secret');
        $id = $this->getJson('/api/v1/webhooks', $this->headers)->assertJsonMissingPath('data.0.secret')->json('data.0.id');

        $this->postJson("/api/v1/webhooks/{$id}/test", [], $this->headers)->assertStatus(202)
            ->assertJsonPath('data.status', 'pending')->assertJsonPath('data.response_code', 500);

        preg_match('/^t=(\d+),v1=(\w+)$/', $received[0]->header('X-SocialHub-Signature')[0], $m);
        $this->assertSame(hash_hmac('sha256', $m[1].'.'.$received[0]->body(), $secret), $m[2]);

        $status = 200;
        $this->travel(2)->minutes();
        $this->artisan('webhooks:deliver-due')->assertSuccessful();
        $this->getJson("/api/v1/webhooks/{$id}/deliveries", $this->headers)
            ->assertJsonPath('data.0.status', 'delivered')->assertJsonPath('data.0.attempts', 2);

        // Outra organização não enxerga o webhook.
        $other = $this->makeUser();
        $second = $this->makeOrganization($other, 'Outra');
        $this->actingAs($other);
        $this->getJson("/api/v1/webhooks/{$id}/deliveries", ['X-Organization-Id' => $second->id])->assertNotFound();
    }
}
