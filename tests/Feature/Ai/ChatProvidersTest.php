<?php

namespace Tests\Feature\Ai;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** GPT e Gemini com a chave do cliente; APIs simuladas, nenhuma chamada externa. */
class ChatProvidersTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'chave-do-cliente-1234567890';

    private array $headers;

    private string $brand;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.api_key' => null, 'ai.muse.api_key' => null, 'ai.gpt.api_key' => null, 'ai.gemini.api_key' => null]);
        Http::preventStrayRequests();

        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $this->headers = ['X-Organization-Id' => $organization->id];
        $this->headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $this->headers)->json('data.0.id');
        $this->brand = $this->postJson('/api/v1/brands', ['name' => 'Loja Sol'], $this->headers)->assertCreated()->json('data.id');
    }

    public static function providers(): array
    {
        return [
            'gpt' => ['gpt', 'https://api.openai.com/v1', 'gpt-6.1-terra', true, 401],
            'gemini' => ['gemini', 'https://generativelanguage.googleapis.com/v1beta/openai', 'gemini-3.8-flash', false, 400],
        ];
    }

    #[DataProvider('providers')]
    public function test_checks_the_key_and_generates_text(string $provider, string $url, string $model, bool $limitsTokens, int $refused): void
    {
        Http::fake([
            "{$url}/models" => Http::response(['data' => []]),
            "{$url}/chat/completions" => Http::response([
                'model' => $model,
                'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(['variants' => [['text' => 'Olá', 'hashtags' => []]]])]]],
                'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 10],
            ]),
        ]);

        $this->putJson("/api/v1/ai/keys/{$provider}", ['api_key' => self::KEY], $this->headers)->assertOk();
        $this->postJson('/api/v1/ai/generations', ['brand_id' => $this->brand, 'kind' => 'caption', 'brief' => 'Oi', 'provider' => $provider], $this->headers)
            ->assertCreated()->assertJsonPath('data.variants.0.text', 'Olá');

        Http::assertSent(fn (Request $r) => $r->url() === "{$url}/chat/completions"
            && $r->hasHeader('Authorization', 'Bearer '.self::KEY)
            && $r['model'] === $model && isset($r['max_completion_tokens']) === $limitsTokens);
    }

    #[DataProvider('providers')]
    public function test_a_refused_key_is_not_saved(string $provider, string $url, string $model, bool $limitsTokens, int $refused): void
    {
        Http::fake(["{$url}/models" => Http::response([], $refused)]);

        $this->putJson("/api/v1/ai/keys/{$provider}", ['api_key' => self::KEY], $this->headers)
            ->assertStatus(422)->assertJsonPath('error.code', 'invalid_ai_key');
        $this->assertDatabaseCount('organization_ai_keys', 0);
    }
}
