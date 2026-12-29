<?php

namespace Tests\Feature\Campaigns;

use App\Modules\Tenancy\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignTest extends TestCase
{
    use RefreshDatabase;

    private function headersFor($organization): array
    {
        $headers = ['X-Organization-Id' => $organization->id];
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');

        return $headers;
    }

    public function test_link_click_conversion_commission_and_isolation(): void
    {
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $h = $this->headersFor($organization);

        $campaign = $this->postJson('/api/v1/campaigns', ['name' => 'Verão'], $h)->assertCreated()->json('data.id');
        $creator = $this->postJson('/api/v1/creators', [
            'name' => 'Ana', 'commission_type' => 'percent', 'commission_value' => 1000,
        ], $h)->assertCreated()->json('data.id');
        $this->postJson("/api/v1/campaigns/{$campaign}/links", ['target_url' => 'https://loja.example', 'creator_id' => $creator], $h)
            ->assertStatus(422);
        $this->putJson("/api/v1/campaigns/{$campaign}/creators/{$creator}", ['fee_cents' => 1000], $h)->assertOk();
        $link = $this->postJson("/api/v1/campaigns/{$campaign}/links", [
            'target_url' => 'https://loja.example/p', 'creator_id' => $creator, 'coupon' => 'ANA10',
        ], $h)->assertCreated()->json('data');

        $this->get('/r/'.$link['code'])->assertRedirect('https://loja.example/p')->assertCookieMissing(config('session.cookie'));
        $this->withHeader('User-Agent', 'Googlebot')->get('/r/'.$link['code'])->assertRedirect();
        $this->flushHeaders()->withHeader('Origin', 'http://localhost:5173');
        $this->get('/r/naoexiste')->assertNotFound();

        $sale = ['external_id' => 'PED-1', 'amount_cents' => 20000, 'coupon' => 'ana10'];
        $this->postJson('/api/v1/conversions', $sale, $h)->assertCreated()->assertJsonPath('data.commission_cents', 2000);
        $this->postJson('/api/v1/conversions', $sale, $h)->assertOk()->assertJsonPath('duplicate', true);

        $this->getJson("/api/v1/campaigns/{$campaign}", $h)->assertOk()
            ->assertJsonPath('data.results.clicks', 1)->assertJsonPath('data.results.conversions', 1)
            ->assertJsonPath('data.results.cost_cents', 3000)->assertJsonPath('data.results.roi', 5.6667)
            ->assertJsonPath('data.creators.0.results.revenue_cents', 20000);
        $this->deleteJson("/api/v1/campaigns/{$campaign}", [], $h)->assertStatus(409);

        $this->actingAs($this->addMember($organization, Role::Analyst));
        $this->getJson('/api/v1/creators', $h)->assertOk();
        $this->postJson('/api/v1/creators', ['name' => 'X'], $h)->assertForbidden();

        $other = $this->makeUser();
        $second = $this->makeOrganization($other, 'Outra');
        $this->actingAs($other);
        $h2 = $this->headersFor($second);
        $this->getJson("/api/v1/campaigns/{$campaign}", $h2)->assertNotFound();
        $this->postJson('/api/v1/conversions', ['external_id' => 'Z', 'amount_cents' => 1, 'code' => $link['code']], $h2)->assertStatus(422);
    }
}
