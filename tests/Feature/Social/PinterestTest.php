<?php

namespace Tests\Feature\Social;

use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Models\SocialAccountCredential;
use App\Modules\Social\Providers\PinterestProvider;
use App\Modules\Social\Providers\ProviderSession;
use App\Modules\Social\Providers\PublishContent;
use App\Support\Http\ApiException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PinterestTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://api.pinterest.com/v5';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.pinterest.api_url' => self::API]);
    }

    public function test_login_sends_the_app_credentials_and_reads_the_user(): void
    {
        config(['services.pinterest.app_id' => '1', 'services.pinterest.app_secret' => 's']);
        Http::preventStrayRequests();
        Http::fake([
            self::API.'/oauth/token' => Http::response(['access_token' => 'pina', 'refresh_token' => 'pinr']),
            self::API.'/user_account' => Http::response(['id' => '10', 'username' => 'loja']),
        ]);

        $session = app(PinterestProvider::class)->exchangeCode('abc');

        $this->assertSame(['10', 'loja', 'pina', 'pinr'], [$session->externalId, $session->username, $session->accessToken, $session->refreshToken]);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Basic '.base64_encode('1:s')) && $r['code'] === 'abc');
    }

    public function test_a_pin_goes_to_the_only_board_and_is_not_duplicated(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            self::API.'/boards*' => Http::response(['items' => [['id' => '7', 'name' => 'Ofertas']]]),
            self::API.'/pins' => Http::response(['id' => '99'], 201),
        ]);
        $provider = app(PinterestProvider::class);
        $session = $this->pinSession();
        $content = new PublishContent("Promoção\nVeja em https://exemplo.com.br/oferta.", [$this->image()]);

        $first = $provider->publish($session, 'k', $content);
        $provider->publish($session, 'k', $content);

        $this->assertSame('https://www.pinterest.com/pin/99/', $first->url);
        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => $r->url() === self::API.'/pins' && $r['board_id'] === '7' && $r['title'] === 'Promoção'
            && $r['link'] === 'https://exemplo.com.br/oferta' && $r['media_source']['data'] === base64_encode('jpg'));
    }

    public function test_with_several_boards_the_person_has_to_choose(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::API.'/boards*' => Http::response(['items' => [['id' => '7', 'name' => 'A'], ['id' => '8', 'name' => 'B']]])]);

        try {
            app(PinterestProvider::class)->publish($this->pinSession(), 'k', new PublishContent('Oi', [$this->image()]));
            $this->fail('Publicou sem pasta escolhida.');
        } catch (ApiException $e) {
            $this->assertSame('board_required', $e->errorCode);
        }

        Http::assertSentCount(1);
    }

    public function test_board_choice_is_limited_to_the_account_boards_and_to_the_organization(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::API.'/boards*' => Http::response(['items' => [['id' => '7', 'name' => 'Ofertas']]])]);
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $account = SocialAccount::withoutEvents(fn () => SocialAccount::forceCreate([
            'organization_id' => $organization->id, 'workspace_id' => $organization->workspaces()->withoutGlobalScopes()->firstOrFail()->id,
            'provider' => 'pinterest', 'external_id' => '10', 'username' => 'loja', 'auth_method' => 'oauth',
            'status' => 'connected', 'connected_at' => now(),
        ]));
        SocialAccountCredential::withoutEvents(fn () => SocialAccountCredential::forceCreate([
            'organization_id' => $organization->id, 'social_account_id' => $account->id,
            'access_token' => 't', 'refresh_token' => 'r', 'service_url' => self::API,
        ]));
        $url = "/api/v1/social-accounts/{$account->id}/board";
        $headers = ['X-Organization-Id' => $organization->id, 'X-Workspace-Id' => $account->workspace_id];

        $this->actingAs($owner)->getJson($url.'s', $headers)->assertOk()->assertJsonPath('data.0.id', '7');
        $this->actingAs($owner)->putJson($url, ['board_id' => '999'], $headers)->assertUnprocessable();
        $this->actingAs($owner)->putJson($url, ['board_id' => '7'], $headers)->assertOk()->assertJsonPath('data.board_id', '7');

        $stranger = $this->makeUser();
        $other = $this->makeOrganization($stranger);
        $elsewhere = ['X-Organization-Id' => $other->id, 'X-Workspace-Id' => $other->workspaces()->withoutGlobalScopes()->firstOrFail()->id];
        $this->actingAs($stranger)->getJson($url.'s', $elsewhere)->assertNotFound();
        $this->actingAs($stranger)->putJson($url, ['board_id' => '7'], $elsewhere)->assertNotFound();
    }

    private function pinSession()
    {
        return new ProviderSession('10', 'loja', 'token', 'refresh', self::API);
    }

    private function image(): array
    {
        return ['contents' => 'jpg', 'mime' => 'image/jpeg', 'width' => 1000, 'height' => 1500, 'alt' => ''];
    }
}
