<?php

namespace Tests\Feature\Tenancy;

use App\Modules\Tenancy\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_creates_and_updates_organization(): void
    {
        $user = $this->makeUser();

        $id = $this->actingAs($user)->postJson('/api/v1/organizations', ['name' => 'Loja'])
            ->assertCreated()
            ->assertJsonPath('data.role', 'owner')
            ->assertJsonPath('data.workspaces.0.slug', 'principal')
            ->json('data.id');

        $this->patchJson('/api/v1/organization', ['name' => 'Loja Nova'], ['X-Organization-Id' => $id])
            ->assertOk()
            ->assertJsonPath('data.name', 'Loja Nova')
            ->assertJsonPath('data.slug', 'loja');
    }

    public function test_same_name_gets_a_different_slug(): void
    {
        $first = $this->makeOrganization($this->makeUser(), 'Loja');
        $second = $this->makeOrganization($this->makeUser(), 'Loja');

        $this->assertNotSame($first->slug, $second->slug);
    }

    public function test_another_organization_is_invisible(): void
    {
        $owner = $this->makeUser();
        $this->makeOrganization($owner, 'Minha');
        $foreign = $this->makeOrganization($this->makeUser(), 'Alheia');
        $headers = ['X-Organization-Id' => $foreign->id];

        $this->actingAs($owner)->getJson('/api/v1/organization', $headers)
            ->assertNotFound()->assertJsonPath('error.code', 'organization_not_found');
        $this->patchJson('/api/v1/organization', ['name' => 'Invadida'], $headers)->assertNotFound();
        $this->assertSame('Alheia', $foreign->fresh()->name);

        $this->getJson('/api/v1/me')
            ->assertJsonCount(1, 'data.organizations')
            ->assertJsonPath('data.organizations.0.name', 'Minha')
            ->assertJsonCount(1, 'data.organizations.0.workspaces');
    }

    public function test_organization_header_is_required(): void
    {
        $this->actingAs($this->makeUser())->getJson('/api/v1/organization')
            ->assertBadRequest()->assertJsonPath('error.code', 'organization_required');
    }

    public function test_analyst_can_view_but_not_update(): void
    {
        $organization = $this->makeOrganization($this->makeUser());
        $analyst = $this->addMember($organization, Role::Analyst);
        $headers = ['X-Organization-Id' => $organization->id];

        $this->actingAs($analyst)->getJson('/api/v1/organization', $headers)->assertOk();
        $this->patchJson('/api/v1/organization', ['name' => 'Outro'], $headers)
            ->assertForbidden()->assertJsonPath('error.code', 'forbidden');
    }
}
