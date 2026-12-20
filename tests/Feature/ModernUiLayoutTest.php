<?php

namespace Tests\Feature;

use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class ModernUiLayoutTest extends TestCase
{
    public function test_modern_layout_uses_its_own_manifest_without_mutating_legacy_assets(): void
    {
        $original = public_path();
        $temporary = sys_get_temp_dir().'/atorit-modern-'.Str::uuid();
        $legacyVite = app(Vite::class);
        $originalHot = $legacyVite->hotFile();
        File::ensureDirectoryExists($temporary.'/build-modern');
        try {
            app()->usePublicPath($temporary);
            File::put($temporary.'/hot', 'http://127.0.0.1:8080');
            File::put($temporary.'/build-modern/manifest.json', json_encode([
                'src/app.js' => [
                    'file' => 'assets/app-test.js',
                    'src' => 'src/app.js',
                    'isEntry' => true,
                    'css' => ['assets/app-test.css'],
                ],
            ], JSON_THROW_ON_ERROR));

            $html = view('modern.smoke')->render();
            $this->assertStringContainsString('lang="fa" dir="rtl"', $html);
            $this->assertStringContainsString('/build-modern/assets/app-test.js', $html);
            $this->assertStringContainsString('/build-modern/assets/app-test.css', $html);
            $this->assertStringNotContainsString('127.0.0.1:8080', $html);
            $this->assertStringNotContainsString('/assets/js/app.js', $html);
        } finally {
            app()->usePublicPath($original);
            File::deleteDirectory($temporary);
        }
        $this->assertSame($legacyVite, app(Vite::class));
        $this->assertSame($originalHot, $legacyVite->hotFile());
    }
}
