<?php

namespace Tests\Feature\Tenancy;

use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class TenantScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_query_without_context_fails_closed(): void
    {
        $this->expectException(LogicException::class);

        Workspace::count();
    }

    public function test_queries_and_writes_stay_inside_the_active_organization(): void
    {
        $a = $this->makeOrganization($this->makeUser(), 'A');
        $b = $this->makeOrganization($this->makeUser(), 'B');
        $context = app(TenantContext::class);
        $context->set($a);

        $this->assertSame([$a->id], Workspace::pluck('organization_id')->all());
        $this->assertNull(Workspace::find($context->withoutTenant(
            fn () => Workspace::where('organization_id', $b->id)->value('id'),
        )));

        $this->expectException(LogicException::class);
        (new Workspace(['name' => 'X', 'slug' => 'x']))->forceFill(['organization_id' => $b->id])->save();
    }

    public function test_only_owner_manages_billing_and_agents_never_publish(): void
    {
        $this->assertTrue(Role::Owner->can(Permission::BillingManage));
        $this->assertFalse(Role::Admin->can(Permission::BillingManage));
        $this->assertFalse(Role::AiAgent->can(Permission::PostsPublish));
        $this->assertFalse(Role::AiAgent->can(Permission::PostsApprove));
    }
}
