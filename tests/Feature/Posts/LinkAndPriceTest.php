<?php

namespace Tests\Feature\Posts;

use App\Modules\Developers\Services\HostResolver;
use App\Modules\Posts\Services\LinkChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LinkAndPriceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(HostResolver::class, new class extends HostResolver
        {
            public function resolve(string $host): array
            {
                return match ($host) {
                    'interno.exemplo.com' => ['10.0.0.5'], 'naoexiste.exemplo.com' => [], default => ['93.184.216.34'],
                };
            }
        });
        Http::preventStrayRequests();
        Http::fake([
            'https://loja.exemplo.com/sumiu' => Http::response('', 404),
            'https://loja.exemplo.com/robo' => Http::response('', 403),
            'https://loja.exemplo.com/*' => Http::response('ok'),
        ]);
    }

    public function test_only_broken_or_non_public_links_are_reported(): void
    {
        $warnings = app(LinkChecker::class)->warnings([
            'Veja https://loja.exemplo.com/ok, https://loja.exemplo.com/sumiu. E https://loja.exemplo.com/robo',
            'https://interno.exemplo.com/admin https://naoexiste.exemplo.com',
        ]);

        $this->assertCount(3, $warnings);
        $this->assertStringContainsString('/sumiu não abriu', $warnings[0]);
        // O endereço interno nunca é acessado.
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'interno'));
    }

    public function test_price_table_warns_when_the_product_has_another_value(): void
    {
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $headers = ['X-Organization-Id' => $organization->id];
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');
        $brand = $this->postJson('/api/v1/brands', ['name' => 'Provedor'], $headers)->assertCreated()->json('data.id');
        $kit = [
            'institutional_description' => null, 'target_audience' => null, 'tone_of_voice' => null, 'differentials' => [],
            'products' => [['name' => 'Plano Fibra', 'description' => null, 'price' => '99,90'], ['name' => 'Plano Turbo', 'price' => 'R$ 129']],
            'colors' => [], 'fonts' => [], 'recommended_words' => [], 'forbidden_words' => [], 'approved_examples' => [],
        ];
        $this->putJson("/api/v1/brands/{$brand}/kit", $kit, $headers)->assertOk()->assertJsonPath('data.products.0.price', '99,90');
        $this->putJson("/api/v1/brands/{$brand}/kit", ['products' => [['name' => 'X', 'price' => 'barato']]] + $kit, $headers)
            ->assertUnprocessable();

        Http::fake(fn () => Http::response(['did' => 'did:plc:loja', 'handle' => 'loja.bsky.social', 'accessJwt' => 'a', 'refreshJwt' => 'r']));
        $account = $this->postJson('/api/v1/social-accounts', [
            'provider' => 'bluesky', 'identifier' => 'loja.bsky.social', 'app_password' => 'abcd-efgh-ijkl-mnop', 'consent' => true,
        ], $headers)->assertCreated()->json('data.id');

        $warnings = function (string $text) use ($headers, $brand, $account): string {
            $post = $this->postJson('/api/v1/posts', ['brand_id' => $brand, 'text' => $text, 'targets' => [['account_id' => $account]]], $headers)->assertCreated()->json('data.id');

            return implode(' ', $this->getJson("/api/v1/posts/{$post}/validation", $headers)->json('data.0.warnings') ?? []);
        };

        $this->assertStringContainsString('Plano Fibra custa R$ 99,90', $warnings('Plano Fibra por R$ 79,90'));
        $this->assertSame('', $warnings('Plano Fibra por R$ 99,90'));
        $this->assertSame('', $warnings('Plano Turbo por R$ 129,00'));
    }
}
