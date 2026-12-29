<?php

namespace Tests\Feature\Team;

use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Notifications\InvitationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use RefreshDatabase;

    private function tenant(): array
    {
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);
        $headers = ['X-Organization-Id' => $organization->id];
        $main = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');

        return [$organization, $owner, $headers, $main];
    }

    private function invite(array $headers, array $body): string
    {
        Notification::fake();
        $this->postJson('/api/v1/invitations', $body, $headers)->assertCreated();

        $token = null;
        Notification::assertSentOnDemand(InvitationNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        return $token;
    }

    private function registration(string $token): array
    {
        return [
            'token' => $token, 'name' => 'Cliente', 'password' => 'minhasenha1',
            'password_confirmation' => 'minhasenha1', 'terms_accepted' => true,
        ];
    }

    public function test_invited_client_only_sees_allowed_workspaces(): void
    {
        [, , $headers, $main] = $this->tenant();
        $allowed = $this->postJson('/api/v1/workspaces', ['name' => 'Cliente X'], $headers)->json('data.id');

        $this->postJson('/api/v1/invitations', ['email' => 'c@exemplo.com', 'role' => 'client'], $headers)
            ->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['workspace_ids']]]);

        $token = $this->invite($headers, ['email' => 'C@exemplo.com', 'role' => 'client', 'workspace_ids' => [$allowed]]);
        $this->app['auth']->guard('web')->logout();

        $this->postJson('/api/v1/invitations/lookup', ['token' => $token])
            ->assertOk()->assertJsonPath('data.account_exists', false)->assertJsonPath('data.email', 'c@exemplo.com');
        $this->postJson('/api/v1/invitations/accept', $this->registration($token))
            ->assertOk()
            ->assertJsonPath('data.user.email_verified', true)
            ->assertJsonPath('data.organizations.0.all_workspaces', false)
            ->assertJsonCount(1, 'data.organizations.0.workspaces')
            ->assertJsonPath('data.organizations.0.workspaces.0.id', $allowed);

        $this->getJson('/api/v1/workspaces', $headers)->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/workspaces/{$main}", $headers)->assertNotFound();
        $this->getJson('/api/v1/brands', $headers + ['X-Workspace-Id' => $main])
            ->assertNotFound()->assertJsonPath('error.code', 'workspace_not_found');
        $this->getJson('/api/v1/brands', $headers + ['X-Workspace-Id' => $allowed])->assertOk();
        $this->getJson('/api/v1/members', $headers)->assertForbidden();

        $this->postJson('/api/v1/invitations/accept', ['token' => $token])
            ->assertNotFound()->assertJsonPath('error.code', 'invitation_invalid');
    }

    public function test_existing_account_must_log_in_with_the_invited_email(): void
    {
        [$organization, , $headers] = $this->tenant();
        $user = $this->makeUser(['email' => 'ja@exemplo.com']);
        $token = $this->invite($headers, ['email' => 'ja@exemplo.com', 'role' => 'editor']);

        $this->postJson('/api/v1/invitations/accept', ['token' => $token])
            ->assertForbidden()->assertJsonPath('error.code', 'invitation_email_mismatch');
        $this->app['auth']->guard('web')->logout();
        $this->postJson('/api/v1/invitations/accept', $this->registration($token))
            ->assertConflict()->assertJsonPath('error.code', 'login_required');

        $this->actingAs($user)->postJson('/api/v1/invitations/accept', ['token' => $token])->assertOk();
        $this->assertDatabaseHas('organization_members', ['organization_id' => $organization->id, 'user_id' => $user->id, 'role' => 'editor']);
    }

    public function test_duplicates_resend_revoke_and_expiry(): void
    {
        [, $owner, $headers] = $this->tenant();

        $this->postJson('/api/v1/invitations', ['email' => $owner->email, 'role' => 'editor'], $headers)
            ->assertConflict()->assertJsonPath('error.code', 'already_member');
        $old = $this->invite($headers, ['email' => 'n@exemplo.com', 'role' => 'editor']);
        $this->postJson('/api/v1/invitations', ['email' => 'n@exemplo.com', 'role' => 'editor'], $headers)
            ->assertConflict()->assertJsonPath('error.code', 'invitation_pending');
        $id = $this->getJson('/api/v1/invitations', $headers)->assertJsonPath('meta.total', 1)->json('data.0.id');

        $this->postJson("/api/v1/invitations/{$id}/resend", [], $headers)->assertOk();
        $this->postJson('/api/v1/invitations/lookup', ['token' => $old])->assertNotFound();

        $new = $this->invite($headers, ['email' => 'm@exemplo.com', 'role' => 'editor']);
        $this->travel(8)->days();
        $this->postJson('/api/v1/invitations/lookup', ['token' => $new])->assertNotFound();
        $this->deleteJson("/api/v1/invitations/{$id}", [], $headers)->assertNoContent();
    }

    public function test_owner_protection_and_isolation(): void
    {
        [$organization, $owner, $headers] = $this->tenant();
        $ownerMember = OrganizationMember::where('user_id', $owner->id)->sole()->id;

        $this->patchJson("/api/v1/members/{$ownerMember}", ['role' => 'admin'], $headers)
            ->assertConflict()->assertJsonPath('error.code', 'last_owner');
        $this->postJson('/api/v1/organization/leave', [], $headers)->assertConflict();

        $admin = $this->addMember($organization, Role::Admin);
        $this->actingAs($admin);
        $this->deleteJson("/api/v1/members/{$ownerMember}", [], $headers)->assertForbidden();
        $this->postJson('/api/v1/invitations', ['email' => 'o@exemplo.com', 'role' => 'owner'], $headers)->assertForbidden();
        $this->postJson('/api/v1/invitations', ['email' => 'o@exemplo.com', 'role' => 'ai_agent'], $headers)->assertUnprocessable();

        $foreign = $this->makeOrganization($this->makeUser(), 'Alheia');
        $foreignMember = $foreign->members()->sole()->id;
        $this->deleteJson("/api/v1/members/{$foreignMember}", [], $headers)->assertNotFound();
        $this->getJson('/api/v1/members', $headers)->assertJsonPath('meta.total', 2);

        $this->postJson('/api/v1/organization/leave', [], $headers)->assertNoContent();
        $this->getJson('/api/v1/organization', $headers)->assertNotFound();
    }

    public function test_sessions_are_listed_and_revoked_without_exposing_ids(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->makeUser();
        $other = $this->makeUser();
        foreach (['meu-outro' => $user, 'de-terceiro' => $other] as $id => $u) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $u->id, 'payload' => '', 'last_activity' => time()]);
        }

        $response = $this->actingAs($user)->getJson('/api/v1/me/sessions')->assertOk();
        $this->assertStringNotContainsString('meu-outro', $response->getContent());

        $this->deleteJson('/api/v1/me/sessions/'.hash('sha256', 'de-terceiro'))->assertNotFound();
        $this->deleteJson('/api/v1/me/sessions/'.hash('sha256', 'meu-outro'))->assertNoContent();
        $this->assertDatabaseMissing('sessions', ['id' => 'meu-outro']);
        $this->assertDatabaseHas('sessions', ['id' => 'de-terceiro']);
    }
}
