<?php

namespace Tests\Feature\Privacy;

use Tests\TestCase;

class PrivacyPolicyTest extends TestCase
{
    public function test_policy_is_readable_without_login_or_javascript(): void
    {
        config(['socialhub.legal.document' => null]);

        $this->get('/privacidade')
            ->assertOk()
            ->assertSee('Política de Privacidade')
            ->assertSee('contato@socialhub.teatende.online')
            ->assertSee('id="exclusao"', false)
            ->assertDontSee('CNPJ');
    }
}
