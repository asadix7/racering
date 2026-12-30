<?php

namespace Tests\Feature;

use Tests\TestCase;

class TournamentTypeIconTest extends TestCase
{
    public function test_all_type_icons_render_inline_and_inherit_color(): void
    {
        $icons = [];
        foreach (['elimination', 'league', 'group'] as $type) {
            $html = view('frontend.dashboard.create-tournament._type-icon', ['type' => $type])->render();
            $this->assertStringContainsString('data-ct-type-icon="'.$type.'"', $html);
            $this->assertStringContainsString('viewBox="0 0 24 24"', $html);
            $this->assertStringContainsString('stroke="currentColor"', $html);
            $this->assertStringContainsString('aria-hidden="true"', $html);
            $this->assertStringNotContainsString('url(', $html);
            preg_match_all('/<path\b[^>]*>/u', $html, $paths);
            $this->assertNotEmpty($paths[0]);
            $icons[] = implode('', $paths[0]);
        }
        $this->assertCount(3, array_unique($icons));
    }
}
