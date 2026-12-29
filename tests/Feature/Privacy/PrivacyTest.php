<?php

namespace Tests\Feature\Privacy;

use App\Modules\Tenancy\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_and_account_deletion(): void
    {
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner);
        $this->actingAs($owner);

        $this->postJson('/api/v1/me/export', ['password' => 'errada123'])->assertStatus(422);
        $this->postJson('/api/v1/me/export', ['password' => 'password'])->assertOk()
            ->assertJsonPath('data.account.email', $owner->email)->assertJsonMissingPath('data.account.password');
        $this->deleteJson('/api/v1/me', ['password' => 'password'])->assertStatus(409)
            ->assertJsonPath('error.code', 'sole_owner');

        $editor = $this->addMember($organization, Role::Editor);
        $this->actingAs($editor)->deleteJson('/api/v1/me', ['password' => 'password'])->assertNoContent();
        $this->assertDatabaseMissing('users', ['id' => $editor->id]);
    }

    public function test_organization_deletion_removes_only_its_data(): void
    {
        $owner = $this->makeUser();
        $organization = $this->makeOrganization($owner, 'Apagar');
        $kept = $this->makeOrganization($owner, 'Manter');
        $this->actingAs($owner);
        $headers = ['X-Organization-Id' => $organization->id];
        $headers['X-Workspace-Id'] = $this->getJson('/api/v1/workspaces', $headers)->json('data.0.id');
        $this->postJson('/api/v1/brands', ['name' => 'Marca'], $headers)->assertCreated();

        $this->actingAs($this->addMember($organization, Role::Admin))
            ->deleteJson('/api/v1/organization', ['password' => 'password', 'name' => 'Apagar'], $headers)->assertForbidden();

        $this->actingAs($owner);
        $this->deleteJson('/api/v1/organization', ['password' => 'password', 'name' => 'x'], $headers)->assertStatus(422);
        $this->deleteJson('/api/v1/organization', ['password' => 'password', 'name' => 'Apagar'], $headers)->assertNoContent();

        $this->assertDatabaseMissing('organizations', ['id' => $organization->id]);
        $this->assertSame(0, DB::table('brands')->count());
        $this->assertSame(1, DB::table('workspaces')->where('organization_id', $kept->id)->count());
        $this->artisan('data:prune')->assertSuccessful();
    }
}
