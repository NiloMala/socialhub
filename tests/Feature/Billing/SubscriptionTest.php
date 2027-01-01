<?php

namespace Tests\Feature\Billing;

use App\Modules\Billing\Models\BillingPayment;
use App\Modules\Billing\Models\Plan;
use App\Modules\Tenancy\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private array $headers;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'billing.enabled' => true,
            'billing.mercadopago.access_token' => 'TEST-token',
            'billing.mercadopago.webhook_secret' => 'segredo',
        ]);
    }

    private function signUp(): string
    {
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $this->headers = ['X-Organization-Id' => $organization->id];
        $this->headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $this->headers)->json('data.0.id');

        return $organization->id;
    }

    private function notify(string $type, string $id, string $secret = 'segredo')
    {
        $hash = hash_hmac('sha256', "id:{$id};request-id:req-1;ts:1700000000;", $secret);

        return $this->postJson("/api/v1/webhooks/mercadopago?data.id={$id}&type={$type}", ['type' => $type, 'data' => ['id' => $id]], [
            'x-signature' => "ts=1700000000,v1={$hash}", 'x-request-id' => 'req-1',
        ]);
    }

    public function test_new_organization_starts_a_trial_that_blocks_when_it_ends(): void
    {
        $this->signUp();

        $this->getJson('/api/v1/billing', $this->headers)->assertOk()
            ->assertJsonPath('data.subscription.status', 'trialing')
            ->assertJsonPath('data.plan.slug', 'pro')
            ->assertJsonPath('data.usage.brands.limit', 1)
            ->assertJsonPath('data.usage.posts_per_month.limit', 30)
            ->assertJsonPath('data.usage.storage_mb.limit', 5120);
        $this->getJson('/api/v1/plans')->assertOk()->assertJsonCount(3, 'data');

        $this->postJson('/api/v1/brands', ['name' => 'Marca A'], $this->headers)->assertCreated();
        $this->postJson('/api/v1/brands', ['name' => 'Marca B'], $this->headers)->assertStatus(422);

        $this->travel(15)->days();
        $this->postJson('/api/v1/workspaces', ['name' => 'Outro'], $this->headers)->assertStatus(402);
        $this->getJson('/api/v1/brands', $this->headers)->assertOk();
    }

    public function test_disabled_billing_neither_starts_a_trial_nor_shows_plans(): void
    {
        config(['billing.enabled' => false]);
        $this->signUp();

        $this->getJson('/api/v1/billing', $this->headers)->assertOk()->assertJsonPath('data.subscription', null);
        $this->getJson('/api/v1/plans')->assertJsonCount(0, 'data');
    }

    public function test_quote_applies_volume_discount_only_to_the_annual_cycle(): void
    {
        $this->signUp();
        $pro = Plan::where('slug', 'pro')->firstOrFail();
        $quote = fn (string $cycle, int $brands) => $this->getJson("/api/v1/billing/quote?plan_id={$pro->id}&cycle={$cycle}&brands={$brands}", $this->headers)
            ->assertOk()->json('data.amount_cents');

        $this->assertSame(35880, $quote('annual', 1));
        $this->assertSame(161460, $quote('annual', 5)); // 5 x 358,80 - 10%
        $this->assertSame(22450, $quote('monthly', 5));
    }

    public function test_annual_payment_activates_once_and_bad_signatures_are_refused(): void
    {
        $organization = $this->signUp();
        $pro = Plan::where('slug', 'pro')->firstOrFail();
        Http::fake([
            '*/checkout/preferences' => Http::response(['id' => 'pref-1', 'init_point' => 'https://mp.test/pay'], 201),
            '*/v1/payments/123' => function () {
                return Http::response([
                    'id' => 123, 'status' => 'approved', 'transaction_amount' => 717.60,
                    'external_reference' => BillingPayment::first()->id,
                ]);
            },
        ]);

        $this->postJson('/api/v1/billing/checkout', ['plan_id' => $pro->id, 'cycle' => 'annual', 'brands' => 2], $this->headers)
            ->assertOk()->assertJsonPath('data.checkout_url', 'https://mp.test/pay');

        $this->notify('payment', '123', 'errado')->assertStatus(401);
        $this->getJson('/api/v1/billing', $this->headers)->assertJsonPath('data.subscription.status', 'trialing');

        $this->notify('payment', '123')->assertOk();
        $end = $this->getJson('/api/v1/billing', $this->headers)
            ->assertJsonPath('data.subscription.status', 'active')
            ->assertJsonPath('data.subscription.brands', 2)
            ->assertJsonPath('data.usage.posts_per_month.limit', 600)
            ->json('data.subscription.current_period_end');

        $this->travel(2)->days();
        $this->notify('payment', '123')->assertOk();
        $this->getJson('/api/v1/billing', $this->headers)->assertJsonPath('data.subscription.current_period_end', $end);
        $this->assertDatabaseHas('subscriptions', ['organization_id' => $organization, 'cycle' => 'annual']);
    }

    public function test_monthly_subscription_is_confirmed_then_cancelled(): void
    {
        $this->signUp();
        $plan = Plan::where('slug', 'essencial')->firstOrFail();
        $status = 'authorized';
        Http::fake([
            '*/preapproval' => Http::response(['id' => 'sub-1', 'init_point' => 'https://mp.test/sub'], 201),
            '*/preapproval/sub-1' => function () use (&$status) {
                return Http::response([
                    'id' => 'sub-1', 'status' => $status, 'next_payment_date' => now()->addMonth()->toIso8601String(),
                    'external_reference' => BillingPayment::first()->id,
                ]);
            },
        ]);

        $this->postJson('/api/v1/billing/checkout', ['plan_id' => $plan->id, 'cycle' => 'monthly', 'brands' => 1], $this->headers)->assertOk();
        $this->postJson('/api/v1/billing/sync', [], $this->headers)->assertOk()
            ->assertJsonPath('data.subscription.status', 'active')->assertJsonPath('data.plan.slug', 'essencial');

        // Essencial: o agente não publica sozinho e não há webhooks.
        $this->postJson('/api/v1/api-keys', ['workspace_id' => $this->headers['X-Workspace-Id'] ?? Workspace::withoutGlobalScopes()->where('organization_id', $this->headers['X-Organization-Id'])->value('id'), 'name' => 'Agente', 'scopes' => ['posts.publish']], $this->headers)
            ->assertStatus(422)->assertJsonPath('error.code', 'plan_feature_unavailable');

        $this->postJson('/api/v1/billing/cancel', [], $this->headers)->assertOk()
            ->assertJsonPath('data.subscription.status', 'canceled')->assertJsonPath('data.subscription.blocked', false);
        Http::assertSent(fn ($request) => $request->method() === 'PUT' && $request['status'] === 'cancelled');

        $this->travel(40)->days();
        $this->getJson('/api/v1/billing', $this->headers)->assertJsonPath('data.subscription.blocked', true);
    }
}
