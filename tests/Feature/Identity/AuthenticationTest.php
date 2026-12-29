<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use App\Modules\Identity\Notifications\VerifyEmailNotification;
use App\Support\Audit\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Ana Souza',
            'email' => 'Ana@Exemplo.com',
            'password' => 'minhasenha1',
            'password_confirmation' => 'minhasenha1',
            'organization_name' => 'Agência Exemplo',
            'timezone' => 'America/Manaus',
            'terms_accepted' => true,
        ], $override);
    }

    public function test_register_creates_user_organization_and_workspace(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', $this->payload())
            ->assertCreated()
            ->assertHeader('X-Request-Id')
            ->assertJsonPath('data.user.email', 'ana@exemplo.com')
            ->assertJsonPath('data.user.email_verified', false)
            ->assertJsonPath('data.user.is_platform_admin', false)
            ->assertJsonPath('data.organizations.0.name', 'Agência Exemplo')
            ->assertJsonPath('data.organizations.0.slug', 'agencia-exemplo')
            ->assertJsonPath('data.organizations.0.role', 'owner')
            ->assertJsonPath('data.organizations.0.role_label', 'Proprietário')
            ->assertJsonPath('data.organizations.0.workspaces.0.name', 'Principal')
            ->assertJsonMissingPath('data.user.password');

        $user = User::sole();
        $this->assertAuthenticatedAs($user, 'web');
        Notification::assertSentTo($user, VerifyEmailNotification::class);
        $this->assertTrue(AuditLog::where('action', 'user.registered')->exists());
    }

    public function test_register_validates_in_portuguese_with_the_error_envelope(): void
    {
        $this->makeUser(['email' => 'ana@exemplo.com']);

        $this->postJson('/api/v1/auth/register', $this->payload(['password_confirmation' => 'x', 'terms_accepted' => false]))
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.fields.email.0', 'Este e-mail já está em uso.')
            ->assertJsonPath('error.fields.password.0', 'A confirmação de senha não confere.')
            ->assertJsonPath('error.fields.terms_accepted.0', 'É preciso aceitar os termos de uso.')
            ->assertJsonStructure(['error' => ['message', 'request_id']]);
    }

    public function test_register_cannot_grant_platform_admin(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', $this->payload(['is_platform_admin' => true]))->assertCreated();

        $this->assertFalse(User::sole()->is_platform_admin);
    }

    public function test_login_and_logout(): void
    {
        $user = $this->makeUser(['email' => 'ana@exemplo.com']);

        $this->postJson('/api/v1/auth/login', ['email' => 'ANA@exemplo.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.organizations', []);
        $this->assertAuthenticatedAs($user, 'web');

        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_login_is_blocked_after_five_failures(): void
    {
        $this->makeUser(['email' => 'ana@exemplo.com']);
        $wrong = ['email' => 'ana@exemplo.com', 'password' => 'errada123'];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', $wrong)
                ->assertUnprocessable()
                ->assertJsonPath('error.fields.email.0', 'E-mail ou senha incorretos.');
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'ana@exemplo.com', 'password' => 'password'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonPath('error.code', 'too_many_requests');
    }

    public function test_guest_gets_401_and_unknown_route_404(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
        $this->get('/api/v1/nada')->assertNotFound()->assertJsonPath('error.code', 'not_found');
    }

    public function test_login_requires_an_allowed_origin(): void
    {
        $this->withHeader('Origin', 'https://atacante.example')
            ->postJson('/api/v1/auth/login', ['email' => 'a@b.com', 'password' => 'x'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'stateful_origin_required');
    }
}
