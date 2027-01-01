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

    public function test_profile_hero_variants_preserve_cover_and_isolate_mixed_direction_title(): void
    {
        $cover = Blade::render('<x-modern.ui.profile-hero title="Team_1" />');
        $compact = Blade::render('<x-modern.ui.profile-hero variant="compact" title="Team_1" subtitle="کیف پول تیم" />');
        $this->assertStringContainsString('data-hero-variant="cover"', $cover);
        $this->assertStringContainsString('class="ui-kit-hero-cover"', $cover);
        $this->assertStringContainsString('data-cover-ratio="wide"', $cover);
        $profile = Blade::render('<x-modern.ui.profile-hero title="Team_1" cover-ratio="profile" :heading-level="1" />');
        $this->assertStringContainsString('data-cover-ratio="profile"', $profile);
        $this->assertStringContainsString('<h1 class="ui-profile-title"><bdi>Team_1</bdi></h1>', $profile);
        $this->assertStringContainsString('data-hero-variant="compact"', $compact);
        $this->assertStringNotContainsString('ui-kit-hero-cover', $compact);
        $this->assertStringContainsString('<h2 class="ui-profile-title"><bdi>Team_1</bdi></h2>', $compact);
    }

    public function test_share_control_rejects_non_http_and_credential_urls(): void
    {
        foreach (['javascript:alert(1)', 'https://user:pass@example.com/path', '/relative'] as $url) {
            $html = Blade::render('<x-modern.ui.share-control id="unsafe-share" :url="$url" />', ['url'=>$url]);
            $this->assertStringNotContainsString('data-share-control', $html);
        }
    }

    public function test_dialog_keeps_native_semantics_and_optional_bounded_body(): void
    {
        $html = Blade::render('<x-modern.feedback.dialog id="test-dialog" title="نمونه" description="توضیح" presentation="responsive" size="lg" :scroll-body="true">محتوا</x-modern.feedback.dialog>');
        $this->assertStringContainsString('aria-labelledby="test-dialog-title"', $html);
        $this->assertStringContainsString('aria-describedby="test-dialog-description"', $html);
        $this->assertStringContainsString('data-presentation="responsive"', $html);
        $this->assertStringContainsString('data-size="lg"', $html);
        $this->assertStringContainsString('data-scroll-body="true"', $html);
        $this->assertStringContainsString('data-ui-kit-close-status', $html);
        $legacy = Blade::render('<x-modern.feedback.dialog id="legacy-dialog" title="نمونه">محتوا</x-modern.feedback.dialog>');
        $this->assertStringNotContainsString('data-scroll-body="true"', $legacy);
    }

    public function test_wizard_preserves_server_rendered_panels_and_opt_in_branch_contract(): void
    {
        $html = Blade::render('<x-modern.forms.wizard id="test-wizard" :items="[\'اول\',\'اختیاری\',\'آخر\']" :conditional-steps="[1]" :excluded-steps="[1]"><x-slot:panel1>محتوای شرطی</x-slot:panel1></x-modern.forms.wizard>');
        $this->assertStringContainsString('data-conditional-steps="[1]"', $html);
        $this->assertStringContainsString('data-excluded-steps="[1]"', $html);
        $this->assertStringContainsString('id="test-wizard-step-1"', $html);
        $this->assertStringContainsString('محتوای شرطی', $html);
        $this->assertStringContainsString('<noscript>', $html);
    }

    public function test_team_context_components_keep_links_and_explicit_facts(): void
    {
        $html = Blade::render('<x-modern.team-panel.context-picker id="context-test" :items="$items" selected="a" />', ['items'=>[['value'=>'a','label'=>'آریا','href'=>'/dashboard/teams?team=a']]]);
        $this->assertStringContainsString('href="/dashboard/teams?team=a"', $html);
        $this->assertStringContainsString('aria-current="true"', $html);
        $this->assertStringContainsString('data-ui-action-menu', $html);
        $card = Blade::render('<x-modern.team-panel.team-context-card name="آریا" :member-count="0" :selected="true" />');
        $this->assertStringContainsString('data-selected="true"', $card);
        $this->assertStringContainsString('<bdi>0</bdi>', $card);
        $this->assertStringNotContainsString('نقش شما:', $card);
        $this->assertStringNotContainsString('مشاهده تیم', $card);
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
            $this->assertStringContainsString('id="gallery-follow"', $html);
            $this->assertStringContainsString('data-follow-preview="1"', $html);
            $this->assertStringContainsString('data-follow-initial="1"', $html);
            $this->assertStringContainsString('id="gallery-share-dialog"', $html);
            $this->assertStringContainsString('id="gallery-context-picker-options"', $html);
            $this->assertStringContainsString('id="gallery-record-detail"', $html);
            $this->assertStringContainsString('data-share-url="https://example.com/teams/sample"', $html);
        }
    }
}
