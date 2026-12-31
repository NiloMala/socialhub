<?php

namespace Tests\Feature\Social;

use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Respostas simuladas conforme os lexicons. Não substitui o teste com conta real. */
class SocialAccountTest extends TestCase
{
    use RefreshDatabase;

    private array $body = [
        'provider' => 'bluesky', 'identifier' => '@Loja.bsky.social',
        'app_password' => 'abcd-efgh-ijkl-mnop', 'consent' => true,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function sessionPayload(string $suffix = '1', string $host = 'https://abc.us-east.host.bsky.network'): array
    {
        return [
            'did' => 'did:plc:loja', 'handle' => 'loja.bsky.social',
            'accessJwt' => "access-{$suffix}", 'refreshJwt' => "refresh-{$suffix}",
            'didDoc' => ['service' => [['id' => '#atproto_pds', 'serviceEndpoint' => $host]]],
        ];
    }

    private function fakeOk(): void
    {
        Http::fake([
            '*createSession' => Http::response($this->sessionPayload()),
            '*refreshSession' => Http::response($this->sessionPayload('2')),
            '*deleteSession' => Http::response(),
            '*getProfile*' => Http::response(['displayName' => 'Loja', 'avatar' => 'https://cdn.bsky.app/a.jpg']),
        ]);
    }

    private function headers(): array
    {
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $headers = ['X-Organization-Id' => $organization->id];
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');

        return $headers;
    }

    public function test_connect_encrypts_tokens_and_never_exposes_them(): void
    {
        $this->fakeOk();
        $headers = $this->headers();

        $response = $this->postJson('/api/v1/social-accounts', $this->body, $headers)
            ->assertCreated()
            ->assertJsonPath('data.username', 'loja.bsky.social')
            ->assertJsonPath('data.display_name', 'Loja')
            ->assertJsonPath('data.status', 'connected');

        $this->assertStringNotContainsString('access-1', $response->getContent());
        $row = DB::table('social_account_credentials')->sole();
        $this->assertStringNotContainsString('refresh-1', $row->refresh_token);
        $this->assertSame('https://abc.us-east.host.bsky.network', $row->service_url);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), 'createSession') && $r['identifier'] === 'loja.bsky.social');

        $this->postJson('/api/v1/social-accounts', $this->body, $headers)
            ->assertConflict()->assertJsonPath('error.code', 'account_already_connected');
    }

    public function test_verify_disconnect_and_reconnect_by_connecting_again(): void
    {
        $this->fakeOk();
        $headers = $this->headers();
        $id = $this->postJson('/api/v1/social-accounts', $this->body, $headers)->json('data.id');

        $this->postJson("/api/v1/social-accounts/{$id}/verify", [], $headers)->assertOk()->assertJsonPath('data.status', 'connected');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), 'refreshSession') && $r->hasHeader('Authorization', 'Bearer refresh-1'));

        $this->deleteJson("/api/v1/social-accounts/{$id}", [], $headers)->assertNoContent();
        Http::assertSent(fn ($r) => str_ends_with($r->url(), 'deleteSession') && $r->hasHeader('Authorization', 'Bearer refresh-2'));
        $this->assertDatabaseCount('social_account_credentials', 0);
        $this->getJson('/api/v1/social-accounts', $headers)->assertJsonPath('meta.total', 0);
        $this->postJson("/api/v1/social-accounts/{$id}/verify", [], $headers)
            ->assertConflict()->assertJsonPath('error.code', 'account_disconnected');

        $this->postJson('/api/v1/social-accounts', $this->body, $headers)->assertCreated()->assertJsonPath('data.id', $id);
    }

    public function test_provider_errors_and_expiry(): void
    {
        Http::fakeSequence('*createSession')
            ->push(['error' => 'AuthenticationRequired'], 401)
            ->push([], 500)
            ->push($this->sessionPayload('1', 'https://evil.example/bsky.network'))
            ->push($this->sessionPayload());
        Http::fake([
            '*refreshSession' => Http::response(['error' => 'ExpiredToken'], 400),
            '*getProfile*' => Http::response([], 500),
        ]);
        $headers = $this->headers();
        $post = fn () => $this->postJson('/api/v1/social-accounts', $this->body, $headers);

        $post()->assertUnprocessable()->assertJsonPath('error.code', 'provider_auth_failed');
        $post()->assertStatus(503)->assertJsonPath('error.code', 'provider_unavailable');
        $post()->assertUnprocessable()->assertJsonPath('error.code', 'provider_account_unavailable');
        $id = $post()->assertCreated()->assertJsonPath('data.display_name', null)->json('data.id');

        $this->postJson("/api/v1/social-accounts/{$id}/verify", [], $headers)
            ->assertOk()->assertJsonPath('data.status', 'expired');
    }

    public function test_main_password_is_rejected_before_any_external_call(): void
    {
        Http::fake();
        $headers = $this->headers();

        $this->postJson('/api/v1/social-accounts', ['app_password' => 'MinhaSenha123', 'consent' => false] + $this->body, $headers)
            ->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['app_password', 'consent']]]);
        Http::assertNothingSent();
    }

    public function test_isolation_permissions_and_workspace_protection(): void
    {
        $this->fakeOk();
        $headers = $this->headers();
        $id = $this->postJson('/api/v1/social-accounts', $this->body, $headers)->json('data.id');
        $organizationId = $headers['X-Organization-Id'];

        $this->postJson('/api/v1/workspaces', ['name' => 'Outro'], $headers)->assertCreated();
        $this->deleteJson('/api/v1/workspaces/'.$headers['X-Workspace-Id'], [], $headers)
            ->assertConflict()->assertJsonPath('error.code', 'workspace_not_empty');

        $organization = Organization::find($organizationId);
        $this->actingAs($this->addMember($organization, Role::Analyst));
        $this->getJson("/api/v1/social-accounts/{$id}", $headers)->assertOk();
        $this->deleteJson("/api/v1/social-accounts/{$id}", [], $headers)->assertForbidden();

        $foreign = $this->headers();
        $this->getJson("/api/v1/social-accounts/{$id}", $foreign)->assertNotFound();
        $this->deleteJson("/api/v1/social-accounts/{$id}", [], $foreign)->assertNotFound();
        $this->getJson('/api/v1/social-providers', $foreign)->assertOk()->assertJsonCount(10, 'data');
    }
}
