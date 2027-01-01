<?php

namespace Tests\Feature\Developers;

use App\Modules\Posts\Models\Post;
use App\Modules\Tenancy\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AgentLevelsTest extends TestCase
{
    use RefreshDatabase;

    private array $headers;

    private string $account;

    private $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake(fn ($request) => str_contains($request->url(), 'createSession')
            ? Http::response(['did' => 'did:plc:loja', 'handle' => 'loja.bsky.social', 'accessJwt' => 'a', 'refreshJwt' => 'r'])
            : Http::response([]));

        $this->owner = $this->makeUser();
        $organization = $this->makeOrganization($this->owner);
        $this->actingAs($this->owner);
        $this->headers = ['X-Organization-Id' => $organization->id];
        $this->headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $this->headers)->json('data.0.id');
        $this->account = $this->postJson('/api/v1/social-accounts', [
            'provider' => 'bluesky', 'identifier' => 'loja.bsky.social', 'app_password' => 'abcd-efgh-ijkl-mnop', 'consent' => true,
        ], $this->headers)->json('data.id');
    }

    private function key(array $scopes, string $name = 'Muse'): array
    {
        $token = $this->postJson('/api/v1/api-keys', ['workspace_id' => $this->headers['X-Workspace-Id'] ?? Workspace::withoutGlobalScopes()->where('organization_id', $this->headers['X-Organization-Id'])->value('id'), 'name' => $name, 'scopes' => $scopes], $this->headers)
            ->assertCreated()->json('data.token');
        $workspace = $this->headers['X-Workspace-Id'];

        return ['Authorization' => "Bearer {$token}", 'X-Workspace-Id' => $workspace];
    }

    private function asAgent(): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->flushHeaders();
    }

    private function draft(array $headers): string
    {
        return $this->postJson('/api/v1/posts', ['text' => 'Oferta', 'targets' => [['account_id' => $this->account]]], $headers)
            ->assertCreated()->json('data.id');
    }

    public function test_schedule_level_cannot_publish_and_needs_one_hour(): void
    {
        $agent = $this->key(['posts.view', 'posts.create', 'posts.schedule']);
        $this->asAgent();
        $post = $this->draft($agent);

        $this->postJson("/api/v1/posts/{$post}/publish", [], $agent)->assertForbidden();
        $this->postJson("/api/v1/posts/{$post}/schedule", ['scheduled_at' => now()->addMinutes(10)->toIso8601String()], $agent)
            ->assertUnprocessable()->assertJsonPath('error.code', 'schedule_too_soon');
        $this->postJson("/api/v1/posts/{$post}/schedule", ['scheduled_at' => now()->addHours(2)->toIso8601String()], $agent)
            ->assertOk()->assertJsonPath('data.status', 'scheduled');
        $this->postJson("/api/v1/posts/{$post}/cancel", [], $agent)->assertOk();
    }

    public function test_draft_keys_cannot_schedule_and_publish_keys_still_can(): void
    {
        $drafts = $this->key(['posts.view', 'posts.create'], 'Claude');
        $full = $this->key(['posts.view', 'posts.create', 'posts.publish'], 'Antiga');
        $this->asAgent();
        $post = $this->draft($drafts);
        $at = ['scheduled_at' => now()->addMinutes(10)->toIso8601String()];

        $this->postJson("/api/v1/posts/{$post}/schedule", $at, $drafts)->assertForbidden();
        $this->asAgent();
        $this->postJson("/api/v1/posts/{$post}/schedule", $at, $full)->assertOk();
    }

    public function test_report_counts_only_agent_posts_of_the_organization(): void
    {
        $agent = $this->key(['posts.view', 'posts.create'], 'Claude');
        $this->draft($this->headers);
        $this->asAgent();
        $first = $this->draft($agent);
        $this->draft($agent);
        Post::withoutEvents(fn () => Post::withoutGlobalScopes()->whereKey($first)->update(['status' => 'published']));
        $this->asAgent();

        $this->actingAs($this->owner)->getJson('/api/v1/reports/agents', $this->headers)->assertOk()
            ->assertJsonCount(1, 'data.agents')
            ->assertJsonPath('data.agents.0.name', 'Claude')
            ->assertJsonPath('data.agents.0.created', 2)
            ->assertJsonPath('data.agents.0.published', 1)
            ->assertJsonPath('data.agents.0.waiting', 1);

        $designer = $this->makeUser();
        $other = $this->makeOrganization($designer, 'Outra');
        $headers = ['X-Organization-Id' => $other->id];
        $this->actingAs($designer);
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');
        $this->getJson('/api/v1/reports/agents', $headers)->assertOk()->assertJsonCount(0, 'data.agents');
    }
}
