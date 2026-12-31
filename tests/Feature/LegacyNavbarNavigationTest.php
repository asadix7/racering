<?php

namespace Tests\Feature;

use Tests\TestCase;

class LegacyNavbarNavigationTest extends TestCase
{
    public function test_public_navigation_preserves_destinations_and_team_feature_gate(): void
    {
        config(['teams.public_enabled' => true]);
        $html = view('frontend.layouts.public-nav-links')->render();
        foreach (['home', 'competitions', 'teams.public.index', 'faq'] as $name) {
            $this->assertStringContainsString('href="'.e(route($name)).'"', $html);
        }

        config(['teams.public_enabled' => false]);
        $html = view('frontend.layouts.public-nav-links')->render();
        $this->assertStringNotContainsString('href="'.e(route('teams.public.index')).'"', $html);
        $this->assertStringContainsString('href="'.e(route('competitions')).'"', $html);
    }
}
