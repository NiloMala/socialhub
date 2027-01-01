<?php

namespace Tests\Feature\Ai;

use App\Modules\Tenancy\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Chave de IA do próprio cliente; nenhuma chamada externa. */
class OwnKeyTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'chave-do-cliente-1234567890';

    private $owner;

    private $organization;

    private array $headers;

    private string $brand;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.api_key' => null, 'ai.muse.api_key' => null, 'ai.monthly_generations' => 0]);
        Http::preventStrayRequests();

        $this->owner = $this->makeUser();
        $this->organization = $this->makeOrganization($this->owner);
        $this->actingAs($this->owner);
        $this->headers = ['X-Organization-Id' => $this->organization->id];
        $this->headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $this->headers)->json('data.0.id');
        $this->brand = $this->postJson('/api/v1/brands', ['name' => 'Loja Sol'], $this->headers)->assertCreated()->json('data.id');
    }

    public function test_the_key_is_stored_encrypted_and_never_returned(): void
    {
        $this->putJson('/api/v1/ai/keys/muse', ['api_key' => self::KEY], $this->headers)
            ->assertOk()->assertJsonPath('data.1.connected', true)->assertJsonPath('data.1.hint', '7890')
            ->assertDontSee(self::KEY);

        $this->assertStringNotContainsString(self::KEY, (string) DB::table('organization_ai_keys')->value('api_key'));
        $this->assertStringNotContainsString(self::KEY, (string) DB::table('audit_logs')->get()->toJson());

        $this->deleteJson('/api/v1/ai/keys/muse', [], $this->headers)->assertNoContent();
        $this->assertDatabaseCount('organization_ai_keys', 0);
    }

    public function test_generation_uses_the_client_key_without_spending_the_platform_quota(): void
    {
        Http::fake(['api.meta.ai/v1/chat/completions' => Http::response([
            'model' => 'muse-spark-1.3',
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(['variants' => [['text' => 'Olá', 'hashtags' => []]]])]]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 10],
        ])]);
        $this->putJson('/api/v1/ai/keys/muse', ['api_key' => self::KEY], $this->headers)->assertOk();

        $this->getJson('/api/v1/ai/status', $this->headers)->assertJsonPath('data.providers.1.own_key', true);
        $this->postJson('/api/v1/ai/generations', ['brand_id' => $this->brand, 'kind' => 'caption', 'brief' => 'Oi'], $this->headers)
            ->assertCreated();

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer '.self::KEY));
        $this->assertDatabaseHas('ai_generations', ['own_key' => true, 'cost_usd_micros' => null]);
        $this->getJson('/api/v1/ai/status', $this->headers)->assertJsonPath('data.usage.used', 0);
    }

    public function test_another_organization_never_uses_or_sees_the_key(): void
    {
        $this->putJson('/api/v1/ai/keys/muse', ['api_key' => self::KEY], $this->headers)->assertOk();

        $other = $this->makeUser();
        $foreign = $this->makeOrganization($other, 'Outra');
        $this->actingAs($other);
        $headers = ['X-Organization-Id' => $foreign->id];

        $this->getJson('/api/v1/ai/keys', $headers)->assertOk()->assertJsonPath('data.1.connected', false);
        $this->getJson('/api/v1/ai/status', $headers)->assertJsonPath('data.configured', false);
        $this->deleteJson('/api/v1/ai/keys/muse', [], $headers)->assertNoContent();
        $this->assertDatabaseCount('organization_ai_keys', 1);
    }

    public function test_only_who_manages_developers_handles_the_key(): void
    {
        $editor = $this->addMember($this->organization, Role::Editor);
        $this->actingAs($editor);

        $this->getJson('/api/v1/ai/keys', $this->headers)->assertForbidden();
        $this->putJson('/api/v1/ai/keys/muse', ['api_key' => self::KEY], $this->headers)->assertForbidden();
    }

    public function test_a_claude_key_refused_by_anthropic_is_not_saved(): void
    {
        Http::fake(['api.anthropic.com/v1/models*' => Http::response([], 401)]);

        $this->putJson('/api/v1/ai/keys/claude', ['api_key' => self::KEY], $this->headers)
            ->assertStatus(422)->assertJsonPath('error.code', 'invalid_ai_key');
        $this->assertDatabaseCount('organization_ai_keys', 0);
    }
}
