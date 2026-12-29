<?php

namespace Tests\Feature\Insights;

use App\Modules\Posts\Events\PostFinished;
use App\Modules\Posts\Models\Post;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InsightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_reports_unavailable_metrics_as_null_and_notifications_are_private(): void
    {
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $approver = $this->addMember($organization, Role::Approver);
        $this->actingAs($owner);
        $headers = ['X-Organization-Id' => $organization->id];
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');

        $this->getJson('/api/v1/dashboard', $headers)->assertOk()
            ->assertJsonPath('data.posts.published', 0)
            ->assertJsonPath('data.metrics.reach', null)
            ->assertJsonPath('data.accounts.connected', 0);

        app(TenantContext::class)->runFor($organization, function () use ($headers, $owner) {
            $post = Post::create([
                'workspace_id' => $headers['X-Workspace-Id'], 'created_by' => $owner->id,
                'text' => 'Falhou', 'title' => null, 'status' => 'failed',
            ]);
            event(new PostFinished($post));
        });

        $this->getJson('/api/v1/notifications/count', $headers)->assertJsonPath('data.unread', 1);
        $id = $this->getJson('/api/v1/notifications', $headers)->assertJsonPath('data.0.type', 'post.failed')->json('data.0.id');

        $this->actingAs($approver)->getJson('/api/v1/notifications', $headers)->assertJsonPath('meta.total', 0);
        $this->postJson("/api/v1/notifications/{$id}/read", [], $headers)->assertNotFound();

        $this->actingAs($owner)->postJson('/api/v1/notifications/read-all', [], $headers)->assertNoContent();
        $this->getJson('/api/v1/notifications/count', $headers)->assertJsonPath('data.unread', 0);
    }
}
