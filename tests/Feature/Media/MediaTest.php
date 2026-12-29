<?php

namespace Tests\Feature\Media;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function headers(): array
    {
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $headers = ['X-Organization-Id' => $organization->id];
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');

        return $headers;
    }

    private function upload(array $headers, ?UploadedFile $file = null, array $extra = [])
    {
        return $this->post('/api/v1/media', ['file' => $file ?? UploadedFile::fake()->image('foto.png', 800, 600)] + $extra, $headers);
    }

    public function test_upload_thumbnail_signed_url_duplicates_and_delete(): void
    {
        $headers = $this->headers();
        $file = UploadedFile::fake()->image('foto.png', 800, 600);
        $bytes = file_get_contents($file->getRealPath());

        $first = $this->upload($headers, $file, ['tags' => ['verão']])
            ->assertCreated()->assertJsonPath('data.width', 800)->assertJsonPath('data.duplicate_of', null)->json('data');
        $this->assertNotNull($first['thumbnail_url']);
        $this->get($first['url'])->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($first['thumbnail_url'])->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get(str_replace('original', 'thumbnail', $first['url']))->assertForbidden();

        $this->upload($headers, UploadedFile::fake()->createWithContent('copia.png', $bytes))
            ->assertCreated()->assertJsonPath('data.duplicate_of', $first['id']);

        $this->getJson('/api/v1/media?tag=ver%C3%A3o', $headers)->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/media/usage', $headers)->assertJsonPath('data.count', 2);
        $this->deleteJson("/api/v1/media/{$first['id']}", [], $headers)->assertNoContent();
        $this->get($first['url'])->assertNotFound();
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    public function test_rejects_disguised_files_and_quota(): void
    {
        $headers = $this->headers();

        $this->upload($headers, UploadedFile::fake()->createWithContent('x.png', '<?php echo 1;'))
            ->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['file']]]);
        $this->upload($headers, UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'))
            ->assertUnprocessable();

        config(['socialhub.media.quota_mb' => 0]);
        $this->upload($headers)->assertUnprocessable()->assertJsonPath('error.code', 'storage_quota_exceeded');
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_folders_brand_kit_logo_and_isolation(): void
    {
        $headers = $this->headers();
        $folder = $this->postJson('/api/v1/media-folders', ['name' => 'Logos'], $headers)->assertCreated()->json('data.id');
        $id = $this->upload($headers, extra: ['folder_id' => $folder])->json('data.id');
        $this->getJson('/api/v1/media-folders', $headers)->assertJsonPath('data.0.assets_count', 1);
        $this->deleteJson("/api/v1/media-folders/{$folder}", [], $headers)->assertNoContent();
        $this->getJson('/api/v1/media?folder_id=none', $headers)->assertJsonPath('meta.total', 1);

        $brand = $this->postJson('/api/v1/brands', ['name' => 'Marca'], $headers)->json('data.id');
        $kit = array_fill_keys(['differentials', 'products', 'colors', 'fonts', 'recommended_words', 'forbidden_words', 'approved_examples'], [])
            + ['institutional_description' => null, 'target_audience' => null, 'tone_of_voice' => null];
        $this->putJson("/api/v1/brands/{$brand}/kit", $kit + ['logo_media_id' => $id], $headers)
            ->assertOk()->assertJsonPath('data.logo.id', $id);
        $this->putJson("/api/v1/brands/{$brand}/kit", $kit, $headers)->assertOk()->assertJsonPath('data.logo.id', $id);

        $foreign = $this->headers();
        $this->getJson("/api/v1/media/{$id}", $foreign)->assertNotFound();
        $this->upload($foreign, extra: ['brand_id' => $brand])->assertUnprocessable();
        $foreignBrand = $this->postJson('/api/v1/brands', ['name' => 'Outra'], $foreign)->json('data.id');
        $this->putJson("/api/v1/brands/{$foreignBrand}/kit", $kit + ['logo_media_id' => $id], $foreign)->assertUnprocessable();
    }
}
