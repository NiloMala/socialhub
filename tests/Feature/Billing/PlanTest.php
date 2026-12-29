<?php

namespace Tests\Feature\Billing;

use App\Modules\Billing\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_platform_admins_reach_the_admin_area(): void
    {
        $owner = $this->makeUser();
        $this->makeOrganization($owner);
        $this->actingAs($owner);

        $this->getJson('/api/v1/admin/overview')->assertNotFound();
        $this->getJson('/api/v1/plans')->assertOk()->assertJsonCount(0, 'data');

        $this->artisan('admin:grant', ['email' => $owner->email])->assertSuccessful();
        $this->actingAs($owner->fresh());
        $this->getJson('/api/v1/admin/overview')->assertOk()
            ->assertJsonPath('data.organizations', 1)->assertJsonPath('data.mrr_cents', null);
        $this->getJson('/api/v1/admin/organizations')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_limits_and_blocked_subscription(): void
    {
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $admin = $this->makeUser();
        $this->artisan('admin:grant', ['email' => $admin->email]);
        $plan = Plan::where('slug', 'starter')->firstOrFail();

        $this->actingAs($admin->fresh());
        $this->patchJson("/api/v1/admin/plans/{$plan->id}", ['limits' => ['brands' => 1], 'price_cents' => 9900, 'public' => true])->assertOk();
        $subscription = fn (string $status, array $extra = []) => $this->putJson(
            "/api/v1/admin/organizations/{$organization->id}/subscription",
            ['plan_id' => $plan->id, 'status' => $status] + $extra,
        )->assertOk();
        $subscription('active');
        $this->getJson('/api/v1/admin/overview')->assertJsonPath('data.mrr_cents', 9900);

        $this->actingAs($owner);
        $headers = ['X-Organization-Id' => $organization->id];
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');
        $this->postJson('/api/v1/brands', ['name' => 'Marca A'], $headers)->assertCreated();
        $this->postJson('/api/v1/brands', ['name' => 'Marca B'], $headers)->assertStatus(422)
            ->assertJsonPath('error.code', 'plan_limit_reached');
        $this->getJson('/api/v1/billing', $headers)->assertOk()
            ->assertJsonPath('data.usage.brands.used', 1)->assertJsonPath('data.usage.brands.limit', 1);

        $this->actingAs($admin->fresh());
        $subscription('past_due', ['grace_ends_at' => now()->subDay()->toIso8601String()]);

        $this->actingAs($owner);
        $this->postJson('/api/v1/workspaces', ['name' => 'Novo'], $headers)->assertStatus(402)
            ->assertJsonPath('error.code', 'subscription_inactive');
        $this->getJson('/api/v1/brands', $headers)->assertOk();
        $this->assertDatabaseCount('brands', 1);
    }
}
