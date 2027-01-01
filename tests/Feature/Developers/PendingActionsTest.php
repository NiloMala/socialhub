<?php

namespace Tests\Feature\Developers;

use App\Modules\Posts\Models\Post;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendingActionsTest extends TestCase
{
    use RefreshDatabase;

    private array $headers;

    private string $workspace;

    private $owner;

    private $organization;

    protected function setUp(): void
    {
        parent::setUp();

        $other = $this->makeUser();
        $foreign = $this->makeOrganization($other, 'Outra');
        $this->actingAs($other);
        $foreignWorkspace = $this->getJson('/api/v1/workspaces', ['X-Organization-Id' => $foreign->id])->json('data.0.id');
        $this->pending($foreign->id, $foreignWorkspace, $other->id, 'De outra empresa');

        $this->owner = $this->makeUser();
        $this->organization = $this->makeOrganization($this->owner);
        $this->actingAs($this->owner);
        $this->headers = ['X-Organization-Id' => $this->organization->id];
        $this->workspace = $this->getJson('/api/v1/workspaces', $this->headers)->json('data.0.id');
        $this->pending($this->organization->id, $this->workspace, $this->owner->id, 'Meu post');

        SocialAccount::withoutEvents(fn () => SocialAccount::forceCreate([
            'organization_id' => $this->organization->id, 'workspace_id' => $this->workspace, 'provider' => 'bluesky',
            'external_id' => 'did:9', 'username' => 'loja', 'auth_method' => 'app_password', 'status' => 'expired', 'connected_at' => now(),
        ]));
    }

    public function test_the_person_sees_only_their_own_pending_items(): void
    {
        $this->getJson('/api/v1/attention', $this->headers + ['X-Workspace-Id' => $this->workspace])->assertOk()
            ->assertJsonPath('data.awaiting_approval.total', 1)
            ->assertJsonPath('data.awaiting_approval.items.0.title', 'Meu post')
            ->assertJsonPath('data.expired_accounts.0.username', 'loja')
            ->assertDontSee('De outra empresa');
    }

    public function test_a_key_only_sees_what_its_scopes_allow(): void
    {
        $key = fn (array $scopes) => $this->postJson('/api/v1/api-keys', ['workspace_id' => $this->headers['X-Workspace-Id'] ?? Workspace::withoutGlobalScopes()->where('organization_id', $this->headers['X-Organization-Id'])->value('id'), 'name' => 'n8n', 'scopes' => $scopes], $this->headers)
            ->assertCreated()->json('data.token');
        $posts = $key(['posts.view']);
        $none = $key(['brands.view']);

        $this->external($posts)->getJson('/api/v1/attention')->assertOk()->assertJsonPath('data.expired_accounts', null);
        $this->external($none)->getJson('/api/v1/attention')->assertForbidden();
    }

    public function test_needs_a_login(): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        $this->getJson('/api/v1/attention')->assertUnauthorized();
    }

    private function external(string $token): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->flushHeaders();

        return $this->withToken($token)->withHeader('X-Workspace-Id', $this->workspace);
    }

    private function pending(string $organization, string $workspace, string $user, string $title): void
    {
        Post::withoutEvents(fn () => Post::forceCreate([
            'organization_id' => $organization, 'workspace_id' => $workspace, 'created_by' => $user,
            'title' => $title, 'text' => 'x', 'status' => 'pending_approval',
        ]));
    }
}
