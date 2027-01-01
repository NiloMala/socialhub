<?php

namespace Tests\Feature\Developers;

use App\Modules\Developers\Models\ApiKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceKeyTest extends TestCase
{
    use RefreshDatabase;

    private array $headers;

    private string $a;

    private string $b;

    private $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeUser();
        $this->headers = ['X-Organization-Id' => $this->makeOrganization($this->owner)->id];
        $this->actingAs($this->owner);
        $this->a = $this->getJson('/api/v1/workspaces', $this->headers)->json('data.0.id');
        $this->b = $this->postJson('/api/v1/workspaces', ['name' => 'Cliente B'], $this->headers)->assertCreated()->json('data.id');
    }

    private function create(array $extra): array
    {
        return $this->postJson('/api/v1/api-keys', ['name' => 'Agente', 'scopes' => ['workspaces.view', 'posts.view']] + $extra, $this->headers)
            ->assertCreated()->json('data');
    }

    private function asKey(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders(['Authorization' => "Bearer {$token}"]);
    }

    public function test_a_key_only_reaches_its_workspace(): void
    {
        $token = $this->create(['workspace_id' => $this->a])['token'];

        $this->asKey($token)->getJson('/api/v1/workspaces')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->a);
        $this->getJson("/api/v1/workspaces/{$this->b}")->assertNotFound();
        $this->getJson('/api/v1/posts', ['X-Workspace-Id' => $this->a])->assertOk();
        $this->getJson('/api/v1/posts', ['X-Workspace-Id' => $this->b])
            ->assertForbidden()->assertJsonPath('error.code', 'workspace_forbidden');
        $this->assertDatabaseHas('audit_logs', ['action' => 'api_key.workspace_denied']);
    }

    public function test_workspace_is_required_and_must_belong_to_the_organization(): void
    {
        $this->postJson('/api/v1/api-keys', ['name' => 'a', 'scopes' => ['posts.view']], $this->headers)
            ->assertUnprocessable();

        $stranger = $this->makeUser();
        $other = ['X-Organization-Id' => $this->makeOrganization($stranger, 'Outra')->id];
        $foreign = $this->actingAs($stranger)->getJson('/api/v1/workspaces', $other)->json('data.0.id');

        $this->actingAs($this->owner)
            ->postJson('/api/v1/api-keys', ['name' => 'a', 'scopes' => ['posts.view'], 'workspace_id' => $foreign], $this->headers)
            ->assertUnprocessable();
    }

    public function test_legacy_keys_keep_working_until_restricted_and_die_with_the_workspace(): void
    {
        $key = $this->create(['workspace_id' => $this->a]);
        ApiKey::query()->withoutGlobalScopes()->whereKey($key['id'])->update(['all_workspaces' => true]);

        $this->asKey($key['token'])->getJson('/api/v1/workspaces')->assertJsonCount(2, 'data');

        $this->flushHeaders();
        $this->actingAs($this->owner, 'web')
            ->patchJson("/api/v1/api-keys/{$key['id']}", ['workspace_id' => $this->b], $this->headers)
            ->assertOk()->assertJsonPath('data.workspaces.0.name', 'Cliente B');
        $this->deleteJson("/api/v1/workspaces/{$this->b}", [], $this->headers)->assertNoContent();

        $this->asKey($key['token'])->getJson('/api/v1/workspaces')->assertUnauthorized();
    }

    public function test_a_key_can_hold_several_workspaces_and_lose_them_again(): void
    {
        $created = $this->create(['workspace_ids' => [$this->a]]);
        $url = "/api/v1/api-keys/{$created['id']}";

        $this->patchJson($url, ['workspace_ids' => [$this->a, $this->b]], $this->headers)
            ->assertOk()->assertJsonCount(2, 'data.workspaces')->assertJsonPath('data.all_workspaces', false);
        $this->patchJson($url, ['workspace_ids' => []], $this->headers)->assertUnprocessable();
        $this->assertDatabaseHas('audit_logs', ['action' => 'api_key.workspaces_changed']);

        $this->asKey($created['token'])->getJson('/api/v1/workspaces')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/posts', ['X-Workspace-Id' => $this->b])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->actingAs($this->owner)->patchJson($url, ['workspace_ids' => [$this->b]], $this->headers)->assertOk();

        $this->asKey($created['token'])->getJson('/api/v1/posts', ['X-Workspace-Id' => $this->a])->assertForbidden();
    }

    public function test_deleting_a_workspace_never_widens_a_key(): void
    {
        $both = $this->create(['workspace_ids' => [$this->a, $this->b]]);
        $only = $this->create(['workspace_ids' => [$this->b]]);

        $this->deleteJson("/api/v1/workspaces/{$this->b}", [], $this->headers)->assertNoContent();

        $keys = collect($this->getJson('/api/v1/api-keys', $this->headers)->json('data'))->keyBy('id');
        $this->assertNull($keys[$both['id']]['revoked_at']);
        $this->assertSame([$this->a], array_column($keys[$both['id']]['workspaces'], 'id'));
        $this->assertNotNull($keys[$only['id']]['revoked_at']);
        $this->assertFalse($keys[$only['id']]['all_workspaces']);
        $this->asKey($only['token'])->getJson('/api/v1/workspaces')->assertUnauthorized();
    }
}
