<?php

namespace Tests\Feature\Brands;

use App\Modules\Tenancy\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandTest extends TestCase
{
    use RefreshDatabase;

    /** Cria organização e devolve o dono logado com os headers prontos. */
    private function tenant(string $name = 'Org'): array
    {
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner, $name);
        $this->actingAs($owner);
        $headers = ['X-Organization-Id' => $organization->id];
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');

        return [$organization, $owner, $headers];
    }

    private function kit(array $override = []): array
    {
        return array_merge([
            'institutional_description' => 'Somos uma loja.',
            'target_audience' => null,
            'tone_of_voice' => 'Próximo',
            'differentials' => ['Entrega rápida'],
            'products' => [['name' => 'Camiseta']],
            'colors' => [['hex' => '#1A2B3C']],
            'fonts' => [['name' => 'Inter', 'usage' => 'body']],
            'recommended_words' => ['qualidade'],
            'forbidden_words' => [],
            'approved_examples' => [['content' => 'Chegou a coleção!']],
        ], $override);
    }

    public function test_brand_crud_and_search(): void
    {
        [, , $headers] = $this->tenant();

        $id = $this->postJson('/api/v1/brands', ['name' => '100% Algodão', 'website' => 'https://exemplo.com'], $headers)
            ->assertCreated()->assertJsonPath('data.description', null)->json('data.id');
        $this->postJson('/api/v1/brands', ['name' => 'Outra'], $headers)->assertCreated();
        $this->postJson('/api/v1/brands', ['name' => 'Outra'], $headers)
            ->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['name']]]);
        $this->postJson('/api/v1/brands', ['name' => 'X1', 'website' => 'javascript:alert(1)'], $headers)
            ->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['website']]]);

        $this->getJson('/api/v1/brands?search=%25', $headers)
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $id);
        $this->patchJson("/api/v1/brands/{$id}", ['description' => 'Nova'], $headers)
            ->assertOk()->assertJsonPath('data.name', '100% Algodão');
        $this->deleteJson("/api/v1/brands/{$id}", [], $headers)->assertNoContent();
        $this->getJson("/api/v1/brands/{$id}", $headers)->assertNotFound();
        $this->postJson('/api/v1/brands', ['name' => '100% Algodão'], $headers)->assertCreated();
    }

    public function test_brands_are_isolated_by_workspace_and_organization(): void
    {
        [, $owner, $headers] = $this->tenant('A');
        $id = $this->postJson('/api/v1/brands', ['name' => 'Marca A'], $headers)->json('data.id');
        $other = $this->postJson('/api/v1/workspaces', ['name' => 'Varejo'], $headers)->assertCreated()->json('data.id');
        $otherHeaders = ['X-Workspace-Id' => $other] + $headers;

        $this->getJson('/api/v1/brands', $otherHeaders)->assertJsonPath('meta.total', 0);
        $this->getJson("/api/v1/brands/{$id}", $otherHeaders)->assertNotFound();

        [, , $foreign] = $this->tenant('B');
        $this->getJson("/api/v1/brands/{$id}", $foreign)->assertNotFound();
        $this->getJson("/api/v1/brands/{$id}/kit", $foreign)->assertNotFound();
        $this->getJson('/api/v1/brands', ['X-Workspace-Id' => $headers['X-Workspace-Id']] + $foreign)
            ->assertNotFound()->assertJsonPath('error.code', 'workspace_not_found');
        $this->getJson("/api/v1/workspaces/{$headers['X-Workspace-Id']}", $foreign)->assertNotFound();

        $this->actingAs($owner)->getJson('/api/v1/brands', ['X-Organization-Id' => $headers['X-Organization-Id']])
            ->assertBadRequest()->assertJsonPath('error.code', 'workspace_required');
    }

    public function test_workspace_deletion_rules(): void
    {
        [, , $headers] = $this->tenant();
        $first = $headers['X-Workspace-Id'];

        $this->deleteJson("/api/v1/workspaces/{$first}", [], $headers)
            ->assertConflict()->assertJsonPath('error.code', 'last_workspace');

        $this->postJson('/api/v1/workspaces', ['name' => 'Principal'], $headers)->assertUnprocessable();
        $this->postJson('/api/v1/workspaces', ['name' => 'Segundo'], $headers)->assertCreated();
        $brand = $this->postJson('/api/v1/brands', ['name' => 'Marca'], $headers)->json('data.id');

        $this->deleteJson("/api/v1/workspaces/{$first}", [], $headers)
            ->assertConflict()->assertJsonPath('error.code', 'workspace_not_empty');
        $this->deleteJson("/api/v1/brands/{$brand}", [], $headers)->assertNoContent();
        $this->deleteJson("/api/v1/workspaces/{$first}", [], $headers)->assertNoContent();
    }

    public function test_brand_kit_is_empty_then_saved_and_validated(): void
    {
        [, , $headers] = $this->tenant();
        $id = $this->postJson('/api/v1/brands', ['name' => 'Marca'], $headers)->json('data.id');
        $url = "/api/v1/brands/{$id}/kit";

        $this->getJson($url, $headers)->assertOk()
            ->assertJsonPath('data.updated_at', null)->assertJsonPath('data.colors', []);

        $this->putJson($url, $this->kit(), $headers)->assertOk();
        $this->getJson($url, $headers)->assertOk()
            ->assertJsonPath('data.products.0', ['name' => 'Camiseta', 'description' => null, 'price' => null])
            ->assertJsonPath('data.colors.0', ['name' => null, 'hex' => '#1A2B3C'])
            ->assertJsonPath('data.forbidden_words', []);

        $this->putJson($url, $this->kit(['colors' => [['hex' => 'azul']]]), $headers)
            ->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['colors.0.hex']]]);
        $this->putJson($url, ['tone_of_voice' => 'x'], $headers)->assertUnprocessable();
        $this->getJson($url, $headers)->assertJsonPath('data.tone_of_voice', 'Próximo');
    }

    public function test_analyst_reads_but_does_not_change(): void
    {
        [$organization, , $headers] = $this->tenant();
        $id = $this->postJson('/api/v1/brands', ['name' => 'Marca'], $headers)->json('data.id');

        $this->actingAs($this->addMember($organization, Role::Analyst));
        $this->getJson("/api/v1/brands/{$id}", $headers)->assertOk();
        $this->patchJson("/api/v1/brands/{$id}", ['name' => 'Z1'], $headers)->assertForbidden();
        $this->putJson("/api/v1/brands/{$id}/kit", $this->kit(), $headers)->assertForbidden();
        $this->postJson('/api/v1/workspaces', ['name' => 'Novo'], $headers)->assertForbidden();
    }
}
