<?php

namespace Tests\Feature;

use Tests\TestCase;

class FooterTrustBadgeTest extends TestCase
{
    public function test_footer_trust_badges_use_uploaded_images_and_verification_links(): void
    {
        $html = view('frontend.layouts.footer')->render();

        $this->assertStringContainsString('href="https://atorit.com/blog/namad"', $html);
        $this->assertStringContainsString('src="'.asset('uploads/assets/enamad.jpg').'"', $html);
        $this->assertStringContainsString('src="'.asset('uploads/assets/saman.webp').'"', $html);
        $this->assertStringContainsString('href="https://logo.samandehi.ir/Verify.aspx?id=289641&amp;p=uiwkmcsipfvlgvkaaodsrfth"', $html);
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'loading="lazy"'));
        $this->assertStringNotContainsString('trustseal.enamad.ir', $html);
        $this->assertStringNotContainsString('logo.samandehi.ir/logo.aspx', $html);
        $this->assertStringNotContainsString('cassit.ir', $html);
    }
}
