<?php

namespace Tests\Feature;

use Tests\TestCase;

class FooterTrustBadgeTest extends TestCase
{
    public function test_footer_trust_badge_uses_local_image_and_information_link(): void
    {
        $html = view('frontend.layouts.footer')->render();

        $this->assertFileExists(public_path('assets/img/logo-e-nemad.png'));
        $this->assertStringContainsString('href="https://atorit.com/blog/namad"', $html);
        $this->assertStringContainsString('src="'.asset('assets/img/logo-e-nemad.png').'"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringNotContainsString('trustseal.enamad.ir', $html);
        $this->assertStringNotContainsString('logo.samandehi.ir', $html);
        $this->assertStringNotContainsString('cassit.ir', $html);
    }
}
