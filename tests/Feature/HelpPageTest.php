<?php

namespace Tests\Feature;

use Tests\TestCase;

class HelpPageTest extends TestCase
{
    public function test_help_page_is_public_and_every_screenshot_exists(): void
    {
        $html = $this->get('/ajuda')->assertOk()->assertSee('Central de Ajuda')->getContent();

        preg_match_all('#src="/(ajuda-img/[a-z-]+\.jpg)(?:\?v=\d+)?"#', $html, $images);
        $this->assertNotEmpty($images[1]);

        foreach ($images[1] as $image) {
            $this->assertFileExists(public_path($image));
        }
    }
}
