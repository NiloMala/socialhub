<?php

namespace Tests\Feature\Analytics;

use App\Modules\Tenancy\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_collects_snapshots_and_keeps_unknown_metrics_null(): void
    {
        $followers = 10;
        $created = null;
        Http::preventStrayRequests();
        Http::fake(function ($request) use (&$followers, &$created) {
            $url = $request->url();

            return match (true) {
                str_contains($url, 'createSession') => Http::response(['did' => 'did:plc:a', 'handle' => 'a.bsky.social', 'accessJwt' => 'a', 'refreshJwt' => 'r']),
                str_contains($url, 'getProfile') => Http::response(['followersCount' => $followers, 'followsCount' => 1, 'postsCount' => 1]),
                str_contains($url, 'getRecord') => Http::response(['error' => 'RecordNotFound'], 400),
                str_contains($url, 'createRecord') => Http::response(['uri' => $created = 'at://did:plc:a/app.bsky.feed.post/'.$request['rkey']]),
                // Sem bookmarkCount: deve ficar null.
                str_contains($url, 'getPosts') => Http::response(['posts' => [['uri' => $created, 'likeCount' => 3, 'replyCount' => 1, 'repostCount' => 0, 'quoteCount' => 0]]]),
            };
        });

        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $h = ['X-Organization-Id' => $organization->id];
        $h['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $h)->json('data.0.id');
        $account = $this->postJson('/api/v1/social-accounts', [
            'provider' => 'bluesky', 'identifier' => 'a.bsky.social', 'app_password' => 'abcd-efgh-ijkl-mnop', 'consent' => true,
        ], $h)->json('data.id');

        $this->getJson('/api/v1/analytics', $h)->assertOk()
            ->assertJsonPath('data.totals.likes', null)->assertJsonPath('data.accounts.0.followers', null);

        $post = $this->postJson('/api/v1/posts', ['text' => '=HYPERLINK("x")', 'targets' => [['account_id' => $account]]], $h)->json('data.id');
        $this->postJson("/api/v1/posts/{$post}/publish", [], $h)->assertOk();
        $this->artisan('analytics:collect')->assertSuccessful();
        $this->travel(1)->days();
        $followers = 14;
        $this->artisan('analytics:collect')->assertSuccessful();
        $this->artisan('analytics:collect')->assertSuccessful();

        $this->assertDatabaseCount('account_snapshots', 2);
        $this->getJson('/api/v1/analytics', $h)->assertOk()
            ->assertJsonPath('data.accounts.0.followers_growth', 4)
            ->assertJsonPath('data.totals.engagement', 4)
            ->assertJsonPath('data.totals.bookmarks', null)
            ->assertJsonPath('data.best_hours', null)
            ->assertJsonPath('data.top_posts.0.post_id', $post);
        $this->assertStringContainsString("'=HYPERLINK", $this->get('/api/v1/analytics/export', $h)->assertOk()->streamedContent());

        $this->actingAs($this->addMember($organization, Role::Designer));
        $this->getJson('/api/v1/analytics', $h)->assertForbidden();
    }
}
