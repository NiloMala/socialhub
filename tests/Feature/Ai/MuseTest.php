<?php

namespace Tests\Feature\Ai;

use App\Modules\Ai\Models\AiGeneration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Meta Model API simulada; nenhuma chamada externa. */
class MuseTest extends TestCase
{
    use RefreshDatabase;

    private array $headers;

    private string $brand;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.api_key' => null, 'ai.muse.api_key' => 'chave-de-teste', 'ai.monthly_generations' => 5]);
        Storage::fake(config('socialhub.media.disk'));
        Http::preventStrayRequests();

        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $this->headers = ['X-Organization-Id' => $organization->id];
        $this->headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $this->headers)->json('data.0.id');
        $this->brand = $this->postJson('/api/v1/brands', ['name' => 'Loja Sol'], $this->headers)->assertCreated()->json('data.id');
    }

    public function test_generates_text_with_muse_when_it_is_the_only_provider(): void
    {
        Http::fake(['api.meta.ai/v1/chat/completions' => Http::response([
            'model' => 'muse-spark-1.3',
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(['variants' => [['text' => 'Olá verão', 'hashtags' => ['#sol']]]])]]],
            'usage' => ['prompt_tokens' => 1000, 'completion_tokens' => 1000],
        ])]);

        $this->postJson('/api/v1/ai/generations', ['brand_id' => $this->brand, 'kind' => 'caption', 'brief' => 'Verão'], $this->headers)
            ->assertCreated()->assertJsonPath('data.variants.0.text', 'Olá verão');

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer chave-de-teste')
            && $r['model'] === 'muse-spark-1.3' && $r['response_format']['type'] === 'json_schema');
        $this->assertSame(5500, (int) AiGeneration::withoutGlobalScopes()->sole()->cost_usd_micros);
    }

    public function test_generates_an_image_into_the_media_library(): void
    {
        ob_start();
        imagejpeg(imagecreatetruecolor(8, 8));
        $jpeg = ob_get_clean();
        Http::fake(['api.meta.ai/v1/images/generations' => Http::response(['data' => [['b64_json' => base64_encode($jpeg)]]])]);

        $this->postJson('/api/v1/ai/images', ['brand_id' => $this->brand, 'prompt' => 'Praia', 'format' => 'portrait'], $this->headers)
            ->assertCreated()->assertJsonStructure(['data' => ['id', 'media' => ['id', 'url']]]);

        Http::assertSent(fn (Request $r) => $r['size'] === '1024x1280' && $r['model'] === 'muse-image-2.0');
        $this->getJson('/api/v1/media', $this->headers)->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/ai/generations', $this->headers)->assertJsonPath('meta.total', 0);
    }

    public function test_provider_refusal_is_reported_without_storing_anything(): void
    {
        Http::fake(['api.meta.ai/*' => Http::response(['error' => ['code' => 'content_policy_violation']], 400)]);

        $this->postJson('/api/v1/ai/images', ['brand_id' => $this->brand, 'prompt' => 'x', 'format' => 'square'], $this->headers)
            ->assertStatus(422)->assertJsonPath('error.code', 'ai_refused');
        $this->getJson('/api/v1/media', $this->headers)->assertJsonPath('meta.total', 0);
    }
}
