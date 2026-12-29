<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'segredo']);
    }

    private function fakeGoogle(string $email, bool $verified = true, string $id = 'g-1'): void
    {
        $user = (new GoogleUser)->setRaw(['email_verified' => $verified])
            ->map(['id' => $id, 'name' => 'Pessoa Google', 'email' => $email]);
        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($user);
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);
    }

    public function test_creates_a_verified_user_and_signs_in(): void
    {
        $this->fakeGoogle('Nova@Example.com');

        $this->get('/auth/google/callback')->assertRedirect('/painel');

        $user = User::where('email', 'nova@example.com')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('g-1', $user->google_id);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_links_only_an_account_with_confirmed_email(): void
    {
        $confirmed = User::factory()->create(['email' => 'ok@example.com', 'email_verified_at' => now()]);
        $this->fakeGoogle('ok@example.com');
        $this->get('/auth/google/callback')->assertRedirect('/painel');
        $this->assertSame('g-1', $confirmed->fresh()->google_id);
        $this->assertSame(1, User::count());
    }

    public function test_refuses_unconfirmed_accounts_and_unverified_google_emails(): void
    {
        $pending = User::factory()->create(['email' => 'pendente@example.com', 'email_verified_at' => null]);
        $this->fakeGoogle('pendente@example.com');
        $this->get('/auth/google/callback')->assertRedirect('/login?erro=google_conta');
        $this->assertNull($pending->fresh()->google_id);
        $this->assertGuest('web');
    }

    public function test_refuses_email_not_verified_by_google(): void
    {
        $this->fakeGoogle('x@example.com', verified: false);
        $this->get('/auth/google/callback')->assertRedirect('/login?erro=google');
        $this->assertSame(0, User::count());
    }

    public function test_is_hidden_without_credentials(): void
    {
        config(['services.google.client_id' => null]);
        $this->getJson('/api/v1/auth/providers')->assertOk()->assertJsonPath('data.google', false);
        $this->get('/auth/google/redirect')->assertNotFound();
    }
}
