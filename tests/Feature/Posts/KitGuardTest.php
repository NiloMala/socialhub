<?php

namespace Tests\Feature\Posts;

use App\Modules\Brands\Models\Brand;
use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Services\KitGuard;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KitGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_blocks_other_brand_data_and_accepts_the_brand_own(): void
    {
        $user = $this->makeUser();
        $organization = $this->makeOrganization($user);
        app(TenantContext::class)->set($organization, OrganizationMember::where('organization_id', $organization->id)->where('user_id', $user->id)->firstOrFail());
        $workspace = $organization->workspaces()->firstOrFail();
        $brand = Brand::forceCreate(['organization_id' => $organization->id, 'workspace_id' => $workspace->id,
            'name' => 'Aurora', 'website' => 'https://auroratech.online']);
        $brand->kit()->forceCreate(['organization_id' => $organization->id,
            'products' => [['name' => 'Plano', 'description' => 'R$ 59,90 - (12) 98149-3220']],
            'forbidden_words' => ['grátis', '(12) 99763-0186']]);
        $post = (new Post)->forceFill(['workspace_id' => $workspace->id, 'brand_id' => $brand->id]);
        $account = (new SocialAccount)->forceFill(['brand_id' => $brand->id]);
        $check = fn (string $text) => app(KitGuard::class)->check($post, $account, $text);

        $this->assertSame(['errors' => [], 'warnings' => []],
            $check('Plano por R$ 59,90. Ligue 12 98149-3220 ou +55 (12) 98149-3220. www.auroratech.online, 01/01/2027 às 12h'));

        $wrong = $check('GRATIS! Ligue (12) 99763-0186 e acesse outraloja.com.br por R$ 10');
        $this->assertCount(3, $wrong['errors']); // palavra, telefone proibido e telefone fora do kit
        $this->assertCount(2, $wrong['warnings']); // endereço e preço

        $account->brand_id = 'outra';
        $this->assertStringContainsString('outra marca', $check('Oi')['errors'][0]);
    }
}
