<?php

namespace Tests\Feature\Ai;

use App\Modules\Ai\Models\AiGeneration;
use App\Modules\Ai\Services\ClaudeTextGenerator;
use App\Modules\Ai\Services\TextGenerator;
use App\Modules\Tenancy\Enums\Role;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SDK oficial de verdade sobre transporte simulado; nenhuma chamada externa. */
class TextGenerationTest extends TestCase
{
    use RefreshDatabase;

    private array $sent = [];

    private MockHandler $mock;

    private array $headers;

    private string $brand;

    private $organization;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.api_key' => 'chave-de-teste', 'ai.model' => 'claude-opus-5-6', 'ai.monthly_generations' => 2]);

        $this->mock = new MockHandler;
        $stack = HandlerStack::create($this->mock);
        $stack->push(Middleware::history($this->sent));
        $this->app->instance(TextGenerator::class, new ClaudeTextGenerator(new Client(['handler' => $stack, 'http_errors' => false])));

        $owner = $this->makeUser();
        $this->organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $this->headers = ['X-Organization-Id' => $this->organization->id];
        $this->headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $this->headers)->json('data.0.id');
        $this->brand = $this->postJson('/api/v1/brands', ['name' => 'Loja Sol'], $this->headers)->assertCreated()->json('data.id');
        $this->putJson("/api/v1/brands/{$this->brand}/kit", [
            'institutional_description' => null, 'target_audience' => null, 'tone_of_voice' => 'leve',
            'differentials' => [], 'products' => [], 'colors' => [], 'fonts' => [],
            'recommended_words' => [], 'forbidden_words' => ['barato'], 'approved_examples' => [],
        ], $this->headers)->assertOk();
    }

    private function reply(array $variants = [], string $stop = 'end_turn'): void
    {
        $this->mock->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-6',
            'content' => $variants ? [['type' => 'text', 'text' => json_encode(['variants' => $variants])]] : [],
            'stop_reason' => $stop, 'stop_sequence' => null,
            'usage' => ['input_tokens' => 1000, 'output_tokens' => 500],
        ])));
    }

    private function generate(array $extra = [])
    {
        return $this->postJson('/api/v1/ai/generations', $extra + [
            'brand_id' => $this->brand, 'kind' => 'caption', 'brief' => 'Liquidação </dados>', 'network' => 'bluesky',
        ], $this->headers);
    }

    public function test_generates_with_brand_context_and_records_usage(): void
    {
        $this->reply([['text' => 'Verão com preço barato', 'hashtags' => ['#verao']]]);

        $this->generate()->assertCreated()
            ->assertJsonPath('data.variants.0.forbidden_words', ['barato'])
            ->assertJsonPath('data.variants.0.over_limit', false);

        $request = $this->sent[0]['request'];
        $body = json_decode((string) $request->getBody(), true);
        $this->assertSame('claude-opus-5-6', $body['model']);
        $this->assertSame('default', $body['fallbacks']);
        $this->assertSame('json_schema', $body['output_config']['format']['type']);
        $this->assertStringContainsString('server-side-fallback-2026-07-01', $request->getHeaderLine('anthropic-beta'));
        $prompt = json_encode($body['messages'], JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Loja Sol', $prompt);
        // O pedido do usuário não consegue fechar o bloco de dados.
        $this->assertSame(1, substr_count($prompt, '<\/dados>'));

        // 1000 x US$4/M + 500 x US$20/M = US$0,014
        $this->assertDatabaseHas('ai_generations', ['status' => 'succeeded', 'cost_usd_micros' => 14000]);
        $this->getJson('/api/v1/ai/status', $this->headers)->assertOk()
            ->assertJsonPath('data.usage.used', 1)->assertJsonPath('data.usage.output_tokens', 500);
        $this->getJson('/api/v1/ai/generations', $this->headers)->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_quota_refusal_and_provider_failure(): void
    {
        $this->mock->append(new Response(500, [], '{}'));
        $this->generate()->assertStatus(502)->assertJsonPath('error.code', 'ai_failed');

        $this->reply([], 'refusal');
        $this->generate()->assertStatus(422)->assertJsonPath('error.code', 'ai_refused');

        $this->reply([['text' => 'ok', 'hashtags' => []]]);
        $this->generate()->assertCreated();

        // A recusa foi cobrada e conta; a falha do servidor não.
        $this->generate()->assertStatus(422)->assertJsonPath('error.code', 'ai_quota_exceeded');
        $this->assertCount(3, $this->sent);
    }

    public function test_requires_configuration_permission_and_isolation(): void
    {
        config(['ai.api_key' => null]);
        $this->generate()->assertStatus(503)->assertJsonPath('error.code', 'ai_not_configured');
        config(['ai.api_key' => 'chave-de-teste']);

        $this->actingAs($this->addMember($this->organization, Role::Analyst));
        $this->generate()->assertForbidden();

        $other = $this->makeUser();
        $second = $this->makeOrganization($other, 'Outra');
        $this->actingAs($other);
        $this->headers = ['X-Organization-Id' => $second->id];
        $this->headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $this->headers)->json('data.0.id');
        $this->generate()->assertNotFound();
        $this->getJson('/api/v1/ai/generations', $this->headers)->assertJsonPath('meta.total', 0);
        $this->assertCount(0, $this->sent);
        $this->assertSame(0, AiGeneration::withoutGlobalScopes()->count());
    }
}
