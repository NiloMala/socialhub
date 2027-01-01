<?php

namespace Tests\Feature\Social;

use App\Modules\Social\Providers\ProviderException;
use App\Modules\Social\Providers\PublishContent;
use App\Modules\Social\Providers\TikTokProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TikTokProviderTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_needs_the_upload_permission(): void
    {
        config(['services.tiktok.client_key' => 'k', 'services.tiktok.client_secret' => 's']);
        $scope = 'user.info.basic,video.upload';
        Http::fake([
            '*/oauth/token/' => function () use (&$scope) {
                return Http::response(['access_token' => 'a', 'refresh_token' => 'r', 'open_id' => 'open-1', 'scope' => $scope]);
            },
            '*/user/info/*' => Http::response(['data' => ['user' => ['open_id' => 'open-1', 'display_name' => 'Loja da Ana']], 'error' => ['code' => 'ok']]),
        ]);
        $provider = app(TikTokProvider::class);

        $this->assertStringContainsString('client_key=k', $provider->authorizeUrl('estado'));
        $this->assertStringContainsString('disable_auto_auth=1', $provider->authorizeUrl('estado'));
        $session = $provider->exchangeCode('codigo');
        $this->assertSame(['open-1', 'Loja da Ana', 'r'], [$session->externalId, $session->username, $session->refreshToken]);

        $scope = 'user.info.basic';
        $this->expectException(ProviderException::class);
        $provider->exchangeCode('codigo');
    }

    public function test_video_goes_to_the_inbox_only_once(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('v.mp4', str_repeat('a', 2000));
        Http::fake([
            '*/post/publish/inbox/video/init/' => Http::response(['data' => ['publish_id' => 'pub-1', 'upload_url' => 'https://open-upload.tiktokapis.com/video/?id=1'], 'error' => ['code' => 'ok']]),
            'open-upload.tiktokapis.com/*' => Http::response('', 201),
        ]);
        $provider = app(TikTokProvider::class);
        $session = $provider->session('open-1', 'Loja', 'a', 'r');
        $content = new PublishContent('oi', [], ['disk' => 'local', 'path' => 'v.mp4', 'mime' => 'video/mp4']);

        $this->assertSame('pub-1', $provider->publish($session, 'rec-1', $content)->externalId);
        $provider->publish($session, 'rec-1', $content);

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->method() === 'PUT' && $request->header('Content-Range')[0] === 'bytes 0-1999/2000');
    }

    public function test_error_inside_a_successful_response_is_not_taken_as_success(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('erro.mp4', 'abc');
        Storage::disk('local')->assertExists('erro.mp4');
        Http::fake(['*' => Http::response(['error' => ['code' => 'spam_risk_too_many_pending_share']])]);
        $provider = app(TikTokProvider::class);

        $this->expectException(ProviderException::class);
        $provider->publish($provider->session('open-1', 'Loja', 'a', 'r'), 'rec-2', new PublishContent('', [], ['disk' => 'local', 'path' => 'erro.mp4', 'mime' => 'video/mp4']));
    }
}
