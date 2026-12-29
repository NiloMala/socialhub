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

    public function test_terms_are_public_and_versioned(): void
    {
        $this->get('/termos')->assertOk()->assertSee('Termos de Uso')->assertSee('Lei e foro');

        $this->assertSame('2026-12-29', config('socialhub.terms_version'));
    }
}
