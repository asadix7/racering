<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class ModernUiGalleryRenderTest extends TestCase
{
    public function test_popover_preserves_client_side_binding(): void
    {
        $html = Blade::render('<x-modern.feedback.popover id="test-popover" label="نمونه">محتوا</x-modern.feedback.popover>');

        $this->assertStringContainsString(':aria-expanded="open"', $html);
        $this->assertStringContainsString('id="test-popover"', $html);
    }

    public function test_shared_gallery_renders_in_both_themes(): void
    {
        $this->withoutVite();

        foreach (['light', 'dark'] as $theme) {
            $date = now();
            $html = view('modern.gallery.component-gallery', [
                'theme' => $theme,
                'date' => $date,
                'expiresAt' => $date->copy()->addMinutes(5)->toIso8601String(),
                'paginator' => new LengthAwarePaginator(['sample'], 3, 1, 1, ['path' => '/gallery']),
                'adminPreview' => false,
            ])->render();

            $this->assertStringContainsString('data-theme="'.$theme.'"', $html);
            $this->assertStringContainsString('id="demo-actions"', $html);
            $this->assertStringContainsString('id="demo-line-chart"', $html);
            $this->assertStringContainsString('id="gallery-search"', $html);
        }
    }
}
