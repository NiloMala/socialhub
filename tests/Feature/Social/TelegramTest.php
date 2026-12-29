<?php

namespace Tests\Feature\Social;

use App\Modules\Social\Providers\ProviderException;
use App\Modules\Social\Providers\PublishContent;
use App\Modules\Social\Providers\TelegramProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Bot API simulada; nenhuma chamada externa. */
class TelegramTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = '123456789:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA';

    private function fake(bool $canPost = true): void
    {
        Http::preventStrayRequests();
        Http::fake([
            '*/getMe' => Http::response(['ok' => true, 'result' => ['id' => 99]]),
            '*/getChat' => Http::response(['ok' => true, 'result' => ['id' => -1001234, 'type' => 'channel', 'username' => 'lojasol', 'title' => 'Loja Sol']]),
            '*/getChatMember' => Http::response(['ok' => true, 'result' => ['status' => 'administrator', 'can_post_messages' => $canPost]]),
            '*/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 7, 'chat' => ['username' => 'lojasol']]]),
        ]);
    }

    public function test_connects_a_channel_without_exposing_the_token(): void
    {
        $this->fake();
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $headers = ['X-Organization-Id' => $organization->id];
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');

        $response = $this->postJson('/api/v1/social-accounts', [
            'provider' => 'telegram', 'identifier' => '@LojaSol', 'bot_token' => self::TOKEN, 'consent' => true,
        ], $headers)->assertCreated()
            ->assertJsonPath('data.username', 'lojasol')
            ->assertJsonPath('data.auth_method', 'bot_token')
            ->assertJsonPath('data.profile_url', 'https://t.me/lojasol');

        $this->assertStringNotContainsString(self::TOKEN, $response->getContent());
    }

    public function test_requires_permission_to_post_in_the_channel(): void
    {
        $this->fake(canPost: false);
        $this->expectException(ProviderException::class);

        (new TelegramProvider)->connect('lojasol', self::TOKEN);
    }

    public function test_publishes_once_per_record_key(): void
    {
        $this->fake();
        $provider = new TelegramProvider;
        $session = $provider->connect('lojasol', self::TOKEN);

        $first = $provider->publish($session, 'abc', new PublishContent('Oi'));
        $again = $provider->publish($session, 'abc', new PublishContent('Oi'));

        $this->assertSame('https://t.me/lojasol/7', $first->url);
        $this->assertSame($first->externalId, $again->externalId);
        Http::assertSentCount(4); // getMe, getChat, getChatMember e um único sendMessage
    }

    public function test_does_not_resend_when_delivery_is_unknown(): void
    {
        $this->fake();
        $provider = new TelegramProvider;
        $session = $provider->connect('lojasol', self::TOKEN);
        Http::swap(new Factory);
        Http::fake(fn () => throw new ConnectionException('timeout em '.self::TOKEN));

        foreach ([1, 2] as $attempt) {
            try {
                $provider->publish($session, 'xyz', new PublishContent('Oi'));
                $this->fail('deveria falhar');
            } catch (ProviderException $e) {
                $this->assertSame('provider_unconfirmed', $e->errorCode);
                $this->assertStringNotContainsString(self::TOKEN, $e->getMessage().$e->getPrevious()?->getMessage());
            }
        }
    }
}
