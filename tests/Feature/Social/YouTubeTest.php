<?php

namespace Tests\Feature\Social;

use App\Modules\Social\Providers\PublishContent;
use App\Modules\Social\Providers\YouTubeProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class YouTubeTest extends TestCase
{
    public function test_video_is_sent_to_the_upload_session_only_once(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('youtube.mp4', 'bytes');
        Http::preventStrayRequests();
        Http::fake([
            '*uploadType=resumable&part=snippet,status' => Http::response('', 200, ['Location' => 'https://www.googleapis.com/upload/youtube/v3/videos?upload_id=1']),
            '*upload_id=1' => Http::response(['id' => 'abc'], 201),
        ]);
        $provider = app(YouTubeProvider::class);
        $session = $provider->session('UC1', '@loja', 'access', 'refresh');
        $content = new PublishContent("Oferta <da> semana\nDetalhes", [], ['disk' => 'local', 'path' => 'youtube.mp4', 'mime' => 'video/mp4']);

        $first = $provider->publish($session, 'k', $content);
        $provider->publish($session, 'k', $content);

        $this->assertSame('https://www.youtube.com/watch?v=abc', $first->url);
        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => ($r['snippet']['title'] ?? null) === 'Oferta da semana' && $r['status']['privacyStatus'] === 'public');
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && $r->body() === 'bytes');
    }
}
