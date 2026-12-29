<?php

namespace Tests\Feature\Identity;

use App\Modules\Identity\Notifications\ResetPasswordNotification;
use App\Modules\Identity\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_update_ignores_email_and_admin_flag(): void
    {
        $user = $this->makeUser(['email' => 'ana@exemplo.com']);

        $this->actingAs($user)->patchJson('/api/v1/me', [
            'name' => 'Novo Nome', 'locale' => 'en', 'email' => 'outro@exemplo.com', 'is_platform_admin' => true,
        ])->assertOk()->assertJsonPath('data.name', 'Novo Nome')->assertJsonPath('data.locale', 'en');

        $user->refresh();
        $this->assertSame('ana@exemplo.com', $user->email);
        $this->assertFalse($user->is_platform_admin);
    }

    public function test_password_change_requires_the_current_one_and_ends_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->makeUser();
        DB::table('sessions')->insert(['id' => 'outro-aparelho', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $new = ['password' => 'novasenha1', 'password_confirmation' => 'novasenha1'];

        $this->actingAs($user)->putJson('/api/v1/me/password', ['current_password' => 'errada'] + $new)
            ->assertUnprocessable()
            ->assertJsonPath('error.fields.current_password.0', 'A senha atual está incorreta.');

        $this->actingAs($user)->putJson('/api/v1/me/password', ['current_password' => 'password'] + $new)
            ->assertNoContent();

        $this->assertTrue(Hash::check('novasenha1', $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'outro-aparelho']);
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $user = $this->makeUser(['email' => 'ana@exemplo.com']);

        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ana@exemplo.com'])->assertAccepted();
        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'x@exemplo.com'])->assertAccepted();
        $this->assertSame($known->json(), $unknown->json());

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use (&$token, $user) {
            $token = $notification->token;

            return str_starts_with($notification->url($user), 'http://localhost:5173/redefinir-senha?token=');
        });

        $data = ['email' => 'ana@exemplo.com', 'password' => 'novasenha1', 'password_confirmation' => 'novasenha1'];

        $this->postJson('/api/v1/auth/reset-password', ['token' => 'invalido'] + $data)
            ->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['token']]]);
        $this->postJson('/api/v1/auth/reset-password', ['token' => $token] + $data)->assertOk();

        $this->assertGuest('web');
        $this->assertTrue(Hash::check('novasenha1', $user->fresh()->password));
    }

    public function test_email_verification_link(): void
    {
        Notification::fake();
        $user = $this->makeUser(['email_verified_at' => null]);

        $this->actingAs($user)->postJson('/api/v1/auth/email/resend')->assertAccepted();

        $url = null;
        Notification::assertSentTo($user, VerifyEmailNotification::class, function ($notification) use (&$url, $user) {
            $url = $notification->url($user);

            return true;
        });

        $this->get($url.'x')->assertRedirect('http://localhost:5173/email-verificado?status=invalid');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        $this->get($url)->assertRedirect('http://localhost:5173/email-verificado?status=success');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }
}
