<?php

namespace Tests\Feature;

use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Blade;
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
    public function test_public_layout_is_opt_in_and_preserves_canonical_and_shared_assets(): void
    {
        $original = public_path();
        $temporary = sys_get_temp_dir().'/atorit-modern-public-'.Str::uuid();
        File::ensureDirectoryExists($temporary.'/build-modern');
        try {
            app()->usePublicPath($temporary);
            File::put($temporary.'/build-modern/manifest.json', json_encode([
                'src/app.js' => [
                    'file' => 'assets/public-test.js',
                    'src' => 'src/app.js',
                    'isEntry' => true,
                    'css' => ['assets/public-test.css'],
                ],
            ], JSON_THROW_ON_ERROR));
            config(['teams.public_enabled' => true]);
            $html = Blade::render('<x-modern.public.layout title="آزمون عمومی" canonical="https://atorit.com/teams"><x-modern.public.card>محتوا</x-modern.public.card><x-modern.public.filters :action="route(\'teams.public.index\')"><button type="submit">فیلتر</button></x-modern.public.filters></x-modern.public.layout>');

            $this->assertStringContainsString('modern-public"', $html);
            $this->assertStringContainsString('data-theme="dark"', $html);
            $this->assertStringContainsString('localStorage.getItem(\'site_theme\')', $html);
            $this->assertStringContainsString('rel="canonical" href="https://atorit.com/teams"', $html);
            $this->assertStringContainsString('ui-public-header', $html);
            $this->assertStringContainsString('ui-public-footer', $html);
            $this->assertStringContainsString('ui-public-card', $html);
            $this->assertStringContainsString('ui-public-filters', $html);
            $this->assertStringContainsString('href="'.route('competitions').'"', $html);
            $this->assertStringContainsString('href="'.route('teams.public.index').'"', $html);
            $this->assertStringContainsString('href="'.route('login').'"', $html);
            $this->assertStringContainsString('/build-modern/assets/public-test.js', $html);
            $this->assertStringNotContainsString('/assets/js/app.js', $html);

            $default = Blade::render('<x-modern.layout>محتوا</x-modern.layout>');
            $this->assertStringNotContainsString('modern-public"', $default);
            $this->assertStringNotContainsString('site_theme', $default);
            $this->assertStringContainsString('data-theme="light"', $default);
        } finally {
            app()->usePublicPath($original);
            File::deleteDirectory($temporary);
        }
    }

}
