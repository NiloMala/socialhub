<?php

namespace Tests\Feature\Social;

use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Providers\FacebookProvider;
use App\Modules\Social\Providers\InstagramProvider;
use App\Modules\Social\Providers\ProviderException;
use App\Modules\Social\Providers\PublishContent;
use App\Modules\Social\Services\TemporaryMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/** Graph API simulada; nenhuma chamada externa. */
class MetaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.meta.app_id' => '1', 'services.meta.app_secret' => 'segredo', 'services.meta.config_id' => '2']);
        Sleep::fake();
        Http::preventStrayRequests();
    }

    public function test_login_connects_the_page_and_its_instagram(): void
    {
        Http::fake([
            '*/oauth/access_token*' => Http::response(['access_token' => 'user-token']),
            '*/me/accounts*' => Http::response(['data' => [['id' => '100', 'name' => 'Loja Sol', 'access_token' => 'page-token']]]),
            '*/100?*' => Http::response(['id' => '100', 'username' => 'lojasol', 'picture' => ['data' => ['url' => 'https://foto.test/'.str_repeat('a', 700)]], 'instagram_business_account' => ['id' => '200', 'username' => 'loja.sol']]),
        ]);
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $headers = ['X-Organization-Id' => $organization->id];
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');

        $url = $this->postJson('/api/v1/social-accounts/meta/start', ['consent' => true], $headers)->assertOk()->json('data.url');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame('2', $query['config_id']);
        $this->assertStringNotContainsString('segredo', $url);

        $this->get('/auth/meta/callback?code=abc&state='.$query['state'])
            ->assertRedirectContains('/contas?meta=ok&contas=2');

        $accounts = $this->getJson('/api/v1/social-accounts', $headers)->assertOk();
        $this->assertStringNotContainsString('page-token', $accounts->getContent());
        $this->assertSame(['facebook', 'instagram'], SocialAccount::withoutGlobalScopes()->orderBy('provider')->pluck('provider')->all());

        $this->assertGreaterThan(700, strlen(SocialAccount::withoutGlobalScopes()->where('provider', 'facebook')->value('avatar_url')));

        // O estado não vale duas vezes.
        $this->get('/auth/meta/callback?code=abc&state='.$query['state'])->assertRedirectContains('meta=erro');
    }

    public function test_another_user_cannot_finish_the_login(): void
    {
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $headers = ['X-Organization-Id' => $organization->id];
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');
        parse_str(parse_url($this->postJson('/api/v1/social-accounts/meta/start', ['consent' => true], $headers)->json('data.url'), PHP_URL_QUERY), $query);

        $this->actingAs($this->makeUser())->get('/auth/meta/callback?code=abc&state='.$query['state'])
            ->assertRedirectContains('meta=erro');
        Http::assertNothingSent();
    }

    public function test_instagram_carousel_is_published_once(): void
    {
        Http::fake([
            '*/200/media_publish' => Http::response(['id' => '900']),
            '*/200/media' => Http::sequence()->push(['id' => 'c1'])->push(['id' => 'c2'])->push(['id' => 'pai']),
            '*/900?*' => Http::response(['permalink' => 'https://www.instagram.com/p/xyz/']),
            '*' => Http::response(['status_code' => 'FINISHED']),
        ]);
        $provider = app(InstagramProvider::class);
        $session = $provider->session('200', 'loja.sol', 'page-token');
        $image = ['contents' => 'x', 'mime' => 'image/jpeg', 'width' => 1080, 'height' => 1080, 'alt' => '', 'url' => 'https://exemplo.test/a.jpg'];
        $content = new PublishContent('Oi', [$image, $image]);

        $this->assertSame('https://www.instagram.com/p/xyz/', $provider->publish($session, 'k1', $content)->url);
        $provider->publish($session, 'k1', $content);

        Http::assertSent(fn ($r) => ($r['media_type'] ?? null) === 'CAROUSEL' && $r['children'] === 'c1,c2' && $r['caption'] === 'Oi');
        $this->assertCount(1, Http::recorded(fn ($r) => str_ends_with($r->url(), '/media_publish')));
    }

    public function test_expired_token_is_reported_as_auth_failure(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 190, 'message' => 'x']], 400)]);
        $this->expectExceptionObject(ProviderException::authFailed());

        app(InstagramProvider::class)->refresh('200|page-token', '');
    }

    public function test_temporary_images_need_a_signature_and_are_removed(): void
    {
        Storage::fake('local');
        $image = ['contents' => 'jpeg', 'mime' => 'image/jpeg', 'width' => 1, 'height' => 1, 'alt' => ''];

        $url = app(TemporaryMedia::class)->share([$image], null, function (array $images) {
            $path = parse_url($images[0]['url'], PHP_URL_PATH);
            $this->get($images[0]['url'])->assertOk()->assertHeader('Content-Type', 'image/jpeg');
            $this->get($path)->assertForbidden();

            return $images[0]['url'];
        });

        $this->assertSame([], Storage::disk('local')->files('meta-temp'));
        $this->get($url)->assertNotFound();
    }

    public function test_video_becomes_a_reel_and_story_has_its_own_type(): void
    {
        Http::fake([
            '*/200/media_publish' => Http::response(['id' => '900']),
            '*/200/media' => Http::response(['id' => 'c1']),
            '*/900?*' => Http::response(['permalink' => 'https://www.instagram.com/reel/xyz/']),
            '*' => Http::response(['status_code' => 'FINISHED']),
        ]);
        $provider = app(InstagramProvider::class);
        $session = $provider->session('200', 'loja.sol', 'page-token');
        $video = ['disk' => 'local', 'path' => 'v.mp4', 'mime' => 'video/mp4', 'url' => 'https://exemplo.test/v.mp4'];

        $provider->publish($session, 'r1', new PublishContent('Oi', [], $video));
        $provider->publish($session, 's1', new PublishContent('Oi', [], $video, 'story'));

        Http::assertSent(fn ($r) => ($r['media_type'] ?? null) === 'REELS' && $r['caption'] === 'Oi' && $r['video_url'] === $video['url']);
        Http::assertSent(fn ($r) => ($r['media_type'] ?? null) === 'STORIES' && ! isset($r['caption']));
    }

    public function test_facebook_video_story_publishes_only_at_the_end(): void
    {
        Http::fake([
            'https://rupload.facebook.com/*' => Http::response(['success' => true]),
            '*/100/video_stories' => Http::sequence()
                ->push(['video_id' => '55', 'upload_url' => 'https://rupload.facebook.com/video-upload/v27.0/55'])
                ->push(['success' => true, 'post_id' => '777']),
            '*/55?*' => Http::response(['status' => ['uploading_phase' => ['status' => 'complete']]]),
        ]);
        $provider = app(FacebookProvider::class);
        $video = ['disk' => 'local', 'path' => 'v.mp4', 'mime' => 'video/mp4', 'url' => 'https://exemplo.test/v.mp4'];

        $result = $provider->publish($provider->session('100', 'x', 'page-token'), 'k', new PublishContent('', [], $video, 'story'));

        $this->assertSame('777', $result->externalId);
        Http::assertSent(fn ($r) => $r->hasHeader('file_url', $video['url']) && $r->hasHeader('Authorization', 'OAuth page-token'));
    }

    public function test_metrics_skip_posts_the_network_no_longer_returns(): void
    {
        Http::fake([
            '*/1?*' => Http::response(['like_count' => 5, 'comments_count' => 2]),
            '*/2?*' => Http::response(['error' => ['code' => 100]], 400),
        ]);
        $provider = app(InstagramProvider::class);

        $metrics = $provider->postMetrics($provider->session('200', 'x', 'page-token'), ['1', '2']);

        $this->assertSame([1], array_keys($metrics));
        $this->assertSame(5, $metrics['1']['likes']);
        $this->assertNull($metrics['1']['reposts']);
    }
}
