<?php

namespace Tests\Feature\Insights;

use App\Modules\Insights\Notifications\PostFailedNotification;
use App\Modules\Posts\Events\PostFinished;
use App\Modules\Posts\Models\Post;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PostFailedEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_post_is_emailed_only_to_who_can_publish_in_that_organization(): void
    {
        Notification::fake();
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $approver = $this->addMember($organization, Role::Approver);
        $stranger = $this->makeUser();
        $this->makeOrganization($stranger, 'Outra');
        $workspaceId = $this->actingAs($owner)
            ->getJson('/api/v1/workspaces', ['X-Organization-Id' => $organization->id])->json('data.0.id');

        $finish = fn (string $status) => app(TenantContext::class)->runFor($organization, fn () => event(new PostFinished(Post::create([
            'workspace_id' => $workspaceId, 'created_by' => $owner->id,
            'text' => 'Promoção', 'title' => null, 'status' => $status,
        ]))));

        $finish('published');
        Notification::assertNothingSent();

        $finish('failed');
        Notification::assertSentTo($owner, PostFailedNotification::class,
            fn (PostFailedNotification $n) => $n->post === 'Promoção' && $n->title === 'Uma publicação falhou');
        Notification::assertNotSentTo([$approver, $stranger], PostFailedNotification::class);
    }
}
