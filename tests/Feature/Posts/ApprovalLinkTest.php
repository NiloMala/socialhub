<?php

namespace Tests\Feature\Posts;

use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Models\PostApprovalLink;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApprovalLinkTest extends TestCase
{
    use RefreshDatabase;

    private array $headers;

    private Organization $organization;

    private string $account;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake(fn ($request) => str_contains($request->url(), 'createSession')
            ? Http::response(['did' => 'did:plc:loja', 'handle' => 'loja.bsky.social', 'accessJwt' => 'a', 'refreshJwt' => 'r'])
            : Http::response([]));

        $owner = $this->makeUser();
        $this->organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $this->headers = ['X-Organization-Id' => $this->organization->id];
        $this->headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $this->headers)->json('data.0.id');
        $this->account = $this->postJson('/api/v1/social-accounts', [
            'provider' => 'bluesky', 'identifier' => 'loja.bsky.social', 'app_password' => 'abcd-efgh-ijkl-mnop', 'consent' => true,
        ], $this->headers)->json('data.id');
    }

    private function createPost(string $text = 'Promoção de verão'): string
    {
        return $this->postJson('/api/v1/posts', ['text' => $text, 'targets' => [['account_id' => $this->account]]], $this->headers)
            ->assertCreated()->json('data.id');
    }

    /** @return string o token do link gerado */
    private function link(string $post, array $body = []): string
    {
        $url = $this->postJson("/api/v1/posts/{$post}/approval-link", $body, $this->headers)->assertCreated()->json('data.url');

        return basename($url);
    }

    private function answer(string $token, string $decision, array $extra = [])
    {
        return $this->post("/aprovar/{$token}", $extra + ['decision' => $decision, 'name' => 'Maria Cliente']);
    }

    private function postStatus(string $post): string
    {
        return app(TenantContext::class)->withoutTenant(fn () => Post::findOrFail($post)->status);
    }

    public function test_client_sees_the_post_and_approves_without_an_account(): void
    {
        $post = $this->createPost();
        $token = $this->link($post);
        $this->assertSame('pending_approval', $this->postStatus($post));
        $this->app['auth']->forgetGuards();

        $this->get("/aprovar/{$token}")->assertOk()->assertSee('Promoção de verão')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->answer($token, 'approve')->assertRedirect("/aprovar/{$token}");
        $this->get("/aprovar/{$token}")->assertSee('Publicação aprovada');
        $this->assertSame('approved', $this->postStatus($post));

        // Segunda resposta não muda nada, e o conteúdo deixa de aparecer.
        $this->answer($token, 'changes', ['comment' => 'mudei de ideia']);
        $this->assertSame('approved', $this->postStatus($post));
        $this->flushSession();
        $this->get("/aprovar/{$token}")->assertSee('já foi respondida')->assertDontSee('Promoção de verão');

        $this->assertDatabaseHas('post_events', ['post_id' => $post, 'type' => 'approved']);
        $this->assertDatabaseHas('post_approval_links', ['post_id' => $post, 'approver_name' => 'Maria Cliente', 'decision' => 'approved']);
        $this->assertDatabaseMissing('post_approval_links', ['token_hash' => $token]);
    }

    public function test_asking_for_changes_needs_a_comment_and_returns_to_draft(): void
    {
        $post = $this->createPost();
        $token = $this->link($post);

        $this->answer($token, 'changes')->assertSessionHasErrors('comment');
        $this->assertSame('pending_approval', $this->postStatus($post));
        $this->answer($token, 'changes', ['comment' => 'Troque o preço'])->assertRedirect();
        $this->assertSame('draft', $this->postStatus($post));
        $this->assertDatabaseHas('post_events', ['post_id' => $post, 'type' => 'rejected']);
    }

    public function test_approval_with_a_date_schedules_the_post(): void
    {
        $post = $this->createPost();
        $token = $this->link($post, ['publish_at' => now()->addDays(2)->toIso8601String()]);

        $this->answer($token, 'approve')->assertRedirect();
        $this->assertSame('scheduled', $this->postStatus($post));
        $this->assertDatabaseHas('post_targets', ['post_id' => $post, 'status' => 'scheduled']);
    }

    public function test_link_stops_working_when_edited_replaced_expired_or_cancelled(): void
    {
        $post = $this->createPost();
        $first = $this->link($post);
        $second = $this->link($post);
        $this->answer($first, 'approve');
        $this->assertSame('pending_approval', $this->postStatus($post));

        $this->patchJson("/api/v1/posts/{$post}", ['text' => 'Outro texto'], $this->headers)->assertOk();
        $this->get("/aprovar/{$second}")->assertSee('não vale mais')->assertDontSee('Outro texto');
        $this->answer($second, 'approve');
        $this->assertSame('draft', $this->postStatus($post));

        $third = $this->link($post);
        $this->travel(8)->days();
        $this->get("/aprovar/{$third}")->assertSee('venceu');
        $this->answer($third, 'approve');
        $this->assertSame('pending_approval', $this->postStatus($post));
        $this->travelBack();

        $fourth = $this->link($post);
        $this->deleteJson("/api/v1/posts/{$post}/approval-link", [], $this->headers)->assertNoContent();
        $this->answer($fourth, 'approve');
        $this->assertSame('pending_approval', $this->postStatus($post));

        $this->get('/aprovar/'.str_repeat('x', 48))->assertNotFound();
    }

    public function test_only_who_can_approve_and_only_inside_the_organization(): void
    {
        $post = $this->createPost();

        $editor = $this->addMember($this->organization, Role::Designer);
        $this->actingAs($editor)->postJson("/api/v1/posts/{$post}/approval-link", [], $this->headers)->assertForbidden();

        $intruder = $this->makeUser();
        $other = $this->makeOrganization($intruder, 'Outra');
        $headers = ['X-Organization-Id' => $other->id];
        $this->actingAs($intruder);
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');
        $this->postJson("/api/v1/posts/{$post}/approval-link", [], $headers)->assertNotFound();

        $this->assertSame(0, app(TenantContext::class)->withoutTenant(fn () => PostApprovalLink::count()));
        $this->assertSame('draft', $this->postStatus($post));
    }
}
