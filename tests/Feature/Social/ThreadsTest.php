<?php

namespace Tests\Feature\Social;

use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Models\SocialAccountCredential;
use App\Modules\Social\Providers\PublishContent;
use App\Modules\Social\Providers\ThreadsProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ThreadsTest extends TestCase
{
    use RefreshDatabase;

    public function test_text_is_published_once_after_the_container_is_ready(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            '*/10/threads_publish' => Http::response(['id' => '99']),
            '*/10/threads' => Http::response(['id' => 'c1']),
            '*/c1?*' => Http::response(['status' => 'FINISHED']),
            '*/99?*' => Http::response(['permalink' => 'https://www.threads.com/@loja/post/x']),
        ]);
        $provider = app(ThreadsProvider::class);
        $session = $provider->session('10', 'loja', 'token');

        $first = $provider->publish($session, 'k', new PublishContent('Oi'));
        $provider->publish($session, 'k', new PublishContent('Oi'));

        $this->assertSame('https://www.threads.com/@loja/post/x', $first->url);
        Http::assertSentCount(4);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/10/threads') && $r['media_type'] === 'TEXT' && $r['text'] === 'Oi');
    }

    public function test_login_exchanges_the_code_for_a_long_lived_token(): void
    {
        config(['services.threads.app_id' => '1', 'services.threads.app_secret' => 's']);
        Http::preventStrayRequests();
        Http::fake([
            '*/oauth/access_token' => Http::response(['access_token' => 'short']),
            'https://graph.threads.com/access_token*' => Http::response(['access_token' => 'long']),
            '*/me?*' => Http::response(['id' => '10', 'username' => 'loja']),
        ]);

        $session = app(ThreadsProvider::class)->exchangeCode('abc#_');

        $this->assertSame(['10', 'loja', 'long'], [$session->externalId, $session->username, $session->accessToken]);
        Http::assertSent(fn ($r) => ($r['code'] ?? null) === 'abc');
    }

    public function test_old_tokens_are_renewed_by_the_daily_command(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://graph.threads.com/refresh_access_token*' => Http::response(['access_token' => 'novo']),
            '*/10?*' => Http::response(['id' => '10', 'username' => 'loja']),
        ]);
        $organization = $this->makeOrganization($this->makeUser());
        $account = SocialAccount::withoutEvents(fn () => SocialAccount::forceCreate([
            'organization_id' => $organization->id, 'workspace_id' => $organization->workspaces()->withoutGlobalScopes()->firstOrFail()->id,
            'provider' => 'threads', 'external_id' => '10', 'username' => 'loja', 'auth_method' => 'oauth',
            'status' => 'connected', 'connected_at' => now(),
        ]));
        SocialAccountCredential::withoutEvents(fn () => SocialAccountCredential::forceCreate([
            'organization_id' => $organization->id, 'social_account_id' => $account->id,
            'access_token' => 'velho', 'refresh_token' => '10|velho', 'service_url' => ThreadsProvider::BASE,
            'created_at' => now()->subDays(40), 'updated_at' => now()->subDays(40),
        ]));

        $this->artisan('social:refresh-tokens')->assertSuccessful();

        $this->assertSame('novo', SocialAccountCredential::withoutGlobalScopes()->firstOrFail()->access_token);
    }
}
