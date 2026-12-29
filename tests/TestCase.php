<?php

namespace Tests;

use App\Models\User;
use App\Modules\Tenancy\Actions\CreateOrganization;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Organization;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Simula o navegador na origem da SPA, que habilita a sessão por cookie.
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    /** Relê do banco para que o modo estrito valha como em produção. */
    protected function makeUser(array $attributes = []): User
    {
        return User::factory()->create($attributes)->fresh();
    }

    protected function makeOrganization(User $owner, string $name = 'Empresa'): Organization
    {
        return app(CreateOrganization::class)->handle($owner, $name)->organization;
    }

    protected function addMember(Organization $organization, Role $role): User
    {
        $user = $this->makeUser();
        $organization->members()->create(['user_id' => $user->id, 'role' => $role]);

        return $user;
    }
}
