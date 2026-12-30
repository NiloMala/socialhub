<?php

namespace Tests\Feature\Social;

use App\Modules\Social\Providers\LinkedInProvider;
use App\Modules\Social\Providers\PublishContent;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LinkedInTest extends TestCase
{
    public function test_text_escapes_reserved_characters_but_keeps_hashtags(): void
    {
        $this->assertSame('Oferta \(hoje\) #verao \# 1', LinkedInProvider::escape('Oferta (hoje) #verao # 1'));
    }

    public function test_images_are_uploaded_then_posted_once(): void
    {
        config(['services.linkedin.version' => '202611']);
        Http::preventStrayRequests();
        Http::fake([
            '*/rest/images?action=initializeUpload' => Http::response(['value' => ['uploadUrl' => 'https://www.linkedin.com/dms-uploads/x', 'image' => 'urn:li:image:1']]),
            'https://www.linkedin.com/dms-uploads/*' => Http::response('', 201),
            '*/rest/posts' => Http::response('', 201, ['x-restli-id' => 'urn:li:share:9']),
        ]);
        $provider = app(LinkedInProvider::class);
        $session = $provider->session('abc', 'Ana Silva', 'token');
        $content = new PublishContent('Oi', [['contents' => 'img', 'mime' => 'image/jpeg', 'width' => 10, 'height' => 10, 'alt' => 'foto']]);

        $first = $provider->publish($session, 'k1', $content);
        $provider->publish($session, 'k1', $content);

        $this->assertSame('urn:li:share:9', $first->externalId);
        Http::assertSentCount(3);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/rest/posts') && $r['author'] === 'urn:li:person:abc'
            && $r['content']['media']['id'] === 'urn:li:image:1' && $r->hasHeader('Linkedin-Version', '202611'));
    }
}
