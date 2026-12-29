<?php

namespace Tests\Feature\Automations;

use App\Modules\Ai\Services\TextGenerator;
use App\Modules\Ai\Services\TextResult;
use App\Modules\Tenancy\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduled_agent_prepares_content_and_never_publishes(): void
    {
        $this->app->instance(TextGenerator::class, new class implements TextGenerator
        {
            public function configured(): bool
            {
                return true;
            }

            public function generate(string $system, string $prompt): TextResult
            {
                return new TextResult([['text' => 'Ideia nova', 'hashtags' => ['#loja']]], 'claude-opus-5-6', 10, 10);
            }
        });
        Http::preventStrayRequests();
        Http::fake(['*createSession' => Http::response(['did' => 'did:plc:a', 'handle' => 'a.bsky.social', 'accessJwt' => 'a', 'refreshJwt' => 'r']), '*' => Http::response([])]);

        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $h = ['X-Organization-Id' => $organization->id];
        $h['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $h)->json('data.0.id');
        $brand = $this->postJson('/api/v1/brands', ['name' => 'Loja'], $h)->json('data.id');
        $account = $this->postJson('/api/v1/social-accounts', [
            'provider' => 'bluesky', 'identifier' => 'a.bsky.social', 'app_password' => 'abcd-efgh-ijkl-mnop', 'consent' => true,
        ], $h)->assertCreated()->json('data.id');

        $id = $this->postJson('/api/v1/automations', [
            'name' => 'Semanal', 'brand_id' => $brand, 'instructions' => 'Ofertas', 'autonomy' => 'approval',
            'account_ids' => [$account], 'quantity' => 1, 'days' => [0, 1, 2, 3, 4, 5, 6], 'time' => '08:00', 'active' => true,
        ], $h)->assertCreated()->json('data.id');

        $this->travel(25)->hours();
        $this->artisan('automations:run-due')->assertSuccessful();
        $this->artisan('automations:run-due')->assertSuccessful();

        $this->getJson("/api/v1/automations/{$id}/runs", $h)->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'succeeded');
        $this->getJson('/api/v1/posts', $h)->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.status', 'pending_approval');
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'createRecord'));

        // Quem criou perde o acesso: a automação para.
        $admin = $this->addMember($organization, Role::Admin);
        $organization->members()->where('user_id', $owner->id)->delete();
        $this->actingAs($admin);
        $this->travel(25)->hours();
        $this->artisan('automations:run-due')->assertSuccessful();
        $this->getJson('/api/v1/automations', $h)->assertJsonPath('data.0.active', false);
        $this->assertDatabaseCount('posts', 1);
    }
}
