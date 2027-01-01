<?php

namespace Tests\Feature\Posts;

use App\Modules\Posts\Models\PostTarget;
use App\Modules\Posts\Services\RecordKey;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Respostas simuladas conforme os lexicons; a fila roda em modo síncrono. */
class PublishingTest extends TestCase
{
    use RefreshDatabase;

    /** Registros existentes na rede simulada, por rkey. */
    private array $records = [];

    private array $createFailures = [];

    private array $headers;

    private string $account;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $url = $request->url();

            return match (true) {
                str_contains($url, 'createSession'), str_contains($url, 'refreshSession') => Http::response([
                    'did' => 'did:plc:loja', 'handle' => 'loja.bsky.social', 'accessJwt' => 'a', 'refreshJwt' => 'r',
                ]),
                str_contains($url, 'getProfile') => Http::response([]),
                str_contains($url, 'getRecord') => isset($this->records[$request['rkey']])
                    ? Http::response(['uri' => 'at://did:plc:loja/app.bsky.feed.post/'.$request['rkey'], 'value' => []])
                    : Http::response(['error' => 'RecordNotFound'], 400),
                str_contains($url, 'uploadBlob') => Http::response(['blob' => [
                    '$type' => 'blob', 'ref' => ['$link' => 'cid'], 'mimeType' => 'image/jpeg', 'size' => 10,
                ]]),
                str_contains($url, 'createRecord') => $this->createRecord($request['rkey']),
            };
        });

        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $this->headers = ['X-Organization-Id' => $organization->id];
        $this->headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $this->headers)->json('data.0.id');
        $this->account = $this->postJson('/api/v1/social-accounts', [
            'provider' => 'bluesky', 'identifier' => 'loja.bsky.social', 'app_password' => 'abcd-efgh-ijkl-mnop', 'consent' => true,
        ], $this->headers)->json('data.id');
    }

    private function createRecord(string $rkey)
    {
        $failure = array_shift($this->createFailures);

        if ($failure === 'lost_response') {   // a rede gravou, mas a resposta não chegou
            $this->records[$rkey] = true;

            return Http::response([], 502);
        }
        if ($failure === 'down') {
            return Http::response([], 500);
        }

        $this->records[$rkey] = true;

        return Http::response(['uri' => 'at://did:plc:loja/app.bsky.feed.post/'.$rkey, 'cid' => 'c']);
    }

    private function createPost(array $extra = []): string
    {
        return $this->postJson('/api/v1/posts', $extra + [
            'text' => 'Promoção de verão ☀ #ofertas', 'targets' => [['account_id' => $this->account]],
        ], $this->headers)->assertCreated()->assertJsonPath('data.status', 'draft')->json('data.id');
    }

    private function action(string $id, string $action, array $body = [])
    {
        return $this->postJson("/api/v1/posts/{$id}/{$action}", $body, $this->headers);
    }

    private function runScheduler(): void
    {
        app(TenantContext::class)->clear();
        $this->artisan('posts:publish-due')->assertSuccessful();
    }

    public function test_publishes_now_with_link_hashtag_and_image(): void
    {
        $media = $this->post('/api/v1/media', ['file' => UploadedFile::fake()->image('a.png', 100, 50)], $this->headers)->json('data.id');
        $id = $this->createPost(['media_ids' => [$media], 'link' => 'https://exemplo.com/p', 'utm' => ['source' => 'bsky']]);

        $this->action($id, 'publish')->assertOk()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.targets.0.status', 'published');
        $this->assertStringStartsWith('https://bsky.app/profile/loja.bsky.social/post/',
            $this->getJson("/api/v1/posts/{$id}", $this->headers)->json('data.targets.0.external_url'));

        Http::assertSent(function ($r) {
            if (! str_contains($r->url(), 'createRecord')) {
                return false;
            }
            $record = $r['record'];
            $tag = collect($record['facets'])->firstWhere('features.0.$type', 'app.bsky.richtext.facet#tag');

            return str_ends_with($record['text'], 'https://exemplo.com/p?utm_source=bsky')
                && substr($record['text'], $tag['index']['byteStart'], $tag['index']['byteEnd'] - $tag['index']['byteStart']) === '#ofertas'
                && $record['embed']['images'][0]['aspectRatio'] === ['width' => 100, 'height' => 50];
        });

        $this->action($id, 'publish')->assertConflict()->assertJsonPath('error.code', 'invalid_post_status');
        $this->patchJson("/api/v1/posts/{$id}", ['text' => 'x'], $this->headers)->assertConflict();
    }

    public function test_lost_response_does_not_duplicate_the_post(): void
    {
        $this->createFailures = ['lost_response'];
        $id = $this->createPost();

        $this->action($id, 'publish')->assertOk()->assertJsonPath('data.status', 'queued')
            ->assertJsonPath('data.targets.0.error_code', 'provider_unavailable');

        $this->travel(2)->minutes();
        $this->runScheduler();

        $this->getJson("/api/v1/posts/{$id}", $this->headers)->assertJsonPath('data.status', 'published');
        $this->assertCount(1, $this->records);
        $this->assertCount(1, Http::recorded(fn ($r) => str_contains($r->url(), 'createRecord')));
    }

    public function test_gives_up_after_five_attempts_and_can_retry(): void
    {
        $this->createFailures = array_fill(0, 5, 'down');
        $id = $this->createPost();
        $this->action($id, 'publish');

        for ($i = 0; $i < 4; $i++) {
            $this->travel(2)->hours();
            $this->runScheduler();
        }

        $this->getJson("/api/v1/posts/{$id}", $this->headers)
            ->assertJsonPath('data.status', 'failed')->assertJsonPath('data.targets.0.attempts', 5);
        $this->action($id, 'retry')->assertOk()->assertJsonPath('data.status', 'published');
    }

    public function test_schedule_cancel_and_due_publication(): void
    {
        $id = $this->createPost();
        $at = now()->addHour()->toIso8601ZuluString();

        $this->action($id, 'schedule', ['scheduled_at' => now()->subMinute()->toIso8601ZuluString()])->assertUnprocessable();
        $this->action($id, 'schedule', ['scheduled_at' => $at])->assertOk()->assertJsonPath('data.status', 'scheduled');
        $this->action($id, 'cancel')->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->action($id, 'schedule', ['scheduled_at' => $at])->assertOk();

        $this->runScheduler();
        $this->getJson("/api/v1/posts/{$id}", $this->headers)->assertJsonPath('data.status', 'scheduled');

        $this->travel(61)->minutes();
        $this->runScheduler();
        $this->runScheduler();
        $this->getJson("/api/v1/posts/{$id}", $this->headers)->assertJsonPath('data.status', 'published');
        $this->assertCount(1, $this->records);

        $this->getJson('/api/v1/calendar?from='.now()->subDay()->toDateString().'&to='.now()->addDay()->toDateString(), $this->headers)
            ->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/posts/{$id}/events", $this->headers)->assertOk();
    }

    public function test_approval_flow_and_permissions(): void
    {
        $organization = Organization::find($this->headers['X-Organization-Id']);
        $editor = $this->addMember($organization, Role::Editor);
        $approver = $this->addMember($organization, Role::Approver);

        $this->actingAs($editor);
        $id = $this->createPost();
        $this->action($id, 'publish')->assertForbidden();
        $this->action($id, 'submit')->assertOk()->assertJsonPath('data.status', 'pending_approval');
        $this->action($id, 'approve')->assertForbidden();

        $this->actingAs($approver);
        $this->action($id, 'reject')->assertUnprocessable();
        $this->action($id, 'approve')->assertOk()->assertJsonPath('data.status', 'approved');

        $this->actingAs($editor)->patchJson("/api/v1/posts/{$id}", ['text' => 'mudou'], $this->headers)
            ->assertOk()->assertJsonPath('data.status', 'draft');
    }

    public function test_validation_isolation_and_csv_import(): void
    {
        $long = $this->createPost(['text' => str_repeat('a', 301)]);
        $this->getJson("/api/v1/posts/{$long}/validation", $this->headers)->assertJsonCount(1, 'data.0.errors');
        $this->action($long, 'publish')->assertUnprocessable()->assertJsonPath('error.code', 'post_invalid');

        $csv = fn (string $body) => UploadedFile::fake()->createWithContent('p.csv', "scheduled_at,text\n".$body);
        $future = now()->addDays(2)->format('Y-m-d H:i');
        $import = fn (string $body) => $this->post('/api/v1/posts/import', ['file' => $csv($body), 'account_ids' => [$this->account]], $this->headers);

        $import("{$future},Um\n2020-01-01 10:00,Dois\n")->assertUnprocessable();
        $this->getJson('/api/v1/posts?status=scheduled', $this->headers)->assertJsonPath('meta.total', 0);
        $import("{$future},Um\n{$future},Dois\n")->assertCreated()->assertJsonPath('data.created', 2);

        $owner = $this->makeUser();
        $foreign = $this->makeOrganization($owner, 'B');
        app(TenantContext::class)->clear();
        $this->actingAs($owner);
        $headers = ['X-Organization-Id' => $foreign->id];
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');

        $this->getJson("/api/v1/posts/{$long}", $headers)->assertNotFound();
        $this->postJson('/api/v1/posts', ['text' => 'x', 'targets' => [['account_id' => $this->account]]], $headers)->assertUnprocessable();
    }

    public function test_record_key_follows_the_tid_format(): void
    {
        $a = RecordKey::generate();
        usleep(2000);

        $this->assertMatchesRegularExpression('/^[234567abcdefghij][234567abcdefghijklmnopqrstuvwxyz]{12}$/', $a);
        $this->assertGreaterThan($a, RecordKey::generate());
        $this->assertSame(0, PostTarget::query()->getQuery()->count());
    }

    private function brandWithWhatsapp(?string $number = '5511900000000'): string
    {
        $brand = $this->postJson('/api/v1/brands', ['name' => 'Loja'], $this->headers)->assertCreated()->json('data.id');
        $this->putJson("/api/v1/brands/{$brand}/kit", $this->kit(['whatsapp_number' => $number]), $this->headers)->assertOk();

        return $brand;
    }

    private function kit(array $extra = []): array
    {
        return $extra + [
            'institutional_description' => null, 'target_audience' => null, 'tone_of_voice' => null,
            'differentials' => [], 'products' => [], 'colors' => [], 'fonts' => [],
            'recommended_words' => [], 'forbidden_words' => [], 'approved_examples' => [],
        ];
    }

    public function test_a_post_gets_its_own_whatsapp_link_and_counts_clicks(): void
    {
        $brand = $this->brandWithWhatsapp();
        $id = $this->createPost(['brand_id' => $brand, 'whatsapp' => ['message' => 'Oi, vi o plano de 300']]);

        $this->getJson("/api/v1/posts/{$id}", $this->headers)->assertJsonPath('data.targets.0.tracking', null);
        $this->action($id, 'publish')->assertOk()->assertJsonPath('data.status', 'published');

        $tracking = $this->getJson("/api/v1/posts/{$id}", $this->headers)->json('data.targets.0.tracking');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'createRecord') && str_ends_with($r['record']['text'], $tracking['url']));

        $path = parse_url($tracking['url'], PHP_URL_PATH);
        $this->get($path, ['User-Agent' => 'WhatsApp/2.23'])->assertRedirect('https://wa.me/5511900000000?text=Oi%2C%20vi%20o%20plano%20de%20300');
        $this->get($path, ['User-Agent' => 'Mozilla/5.0'])->assertRedirect();
        // Verificadores da Meta se passam por celular: redirecionam, mas não contam.
        foreach (['2a03:2880:f806:2b::1', '173.252.95.10'] as $meta) {
            $this->get($path, ['User-Agent' => 'Mozilla/5.0 (iPhone) [FBAN/FBIOS]', 'CF-Connecting-IP' => $meta])->assertRedirect();
        }

        $this->getJson("/api/v1/posts/{$id}", $this->headers)->assertJsonPath('data.targets.0.tracking.clicks', 1);
        $this->getJson('/api/v1/analytics', $this->headers)->assertOk()
            ->assertJsonPath('data.link_clicks.total', 1)
            ->assertJsonPath('data.link_clicks.posts.0.post_id', $id);
        // A tela manda só datas: o dia final vale inteiro.
        $today = now('America/Sao_Paulo')->toDateString();
        $this->getJson("/api/v1/analytics?from={$today}&to={$today}", $this->headers)->assertJsonPath('data.link_clicks.total', 1);
        $this->getJson("/api/v1/dashboard?from={$today}&to={$today}", $this->headers)->assertJsonPath('data.posts.published', 1);

        $other = $this->postJson('/api/v1/workspaces', ['name' => 'Outro'], $this->headers)->json('data.id');
        $this->getJson('/api/v1/analytics', ['X-Workspace-Id' => $other] + $this->headers)->assertJsonPath('data.link_clicks.total', 0);
    }

    public function test_the_whatsapp_link_needs_a_number_and_replaces_the_normal_link(): void
    {
        $brand = $this->brandWithWhatsapp(null);
        $id = $this->createPost(['brand_id' => $brand, 'whatsapp' => ['message' => 'Oi']]);

        $this->action($id, 'publish')->assertUnprocessable()->assertJsonPath('error.code', 'post_invalid');
        $this->patchJson("/api/v1/posts/{$id}", ['link' => 'https://exemplo.com'], $this->headers)->assertUnprocessable();
        $this->patchJson("/api/v1/posts/{$id}", ['whatsapp' => []], $this->headers)->assertUnprocessable();
        $this->patchJson("/api/v1/posts/{$id}", ['whatsapp' => null, 'link' => 'https://exemplo.com'], $this->headers)
            ->assertOk()->assertJsonPath('data.whatsapp', null);

        // Número inválido é recusado; uma tela antiga, sem o campo, não apaga o número salvo.
        $this->putJson("/api/v1/brands/{$brand}/kit", $this->kit(['whatsapp_number' => '(11) 90000-0000']), $this->headers)->assertUnprocessable();
        $this->putJson("/api/v1/brands/{$brand}/kit", $this->kit(['whatsapp_number' => '5511900000000']), $this->headers)->assertOk();
        $this->putJson("/api/v1/brands/{$brand}/kit", $this->kit(), $this->headers)
            ->assertOk()->assertJsonPath('data.whatsapp_number', '5511900000000');
    }

    public function test_networks_without_clickable_links_only_warn(): void
    {
        $brand = $this->brandWithWhatsapp();
        $id = $this->createPost(['brand_id' => $brand, 'whatsapp' => ['message' => 'Oi']]);
        SocialAccount::withoutGlobalScopes()->whereKey($this->account)->update(['provider' => 'instagram']);

        $result = $this->getJson("/api/v1/posts/{$id}/validation", $this->headers)->json('data.0');
        $this->assertNotEmpty(preg_grep('/não é clicável/u', $result['warnings']));
    }
}
