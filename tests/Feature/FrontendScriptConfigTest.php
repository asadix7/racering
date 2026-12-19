<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Models\User;
use Tests\Support\Seeded;
use Tests\TestCase;

class FrontendScriptConfigTest extends TestCase
{
    use DatabaseTransactions;

    private function scriptConfig(string $html, string $id): array
    {
        $this->assertSame(1, preg_match('/<script type="application\/json" id="' . preg_quote($id, '/') . '">(.*?)<\/script>/s', $html, $matches));

        return json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_guest_home_uses_external_scripts_and_safe_json_flash_data(): void
    {
        $message = '</script><script>alert("test")</script> & ` ${literal}';
        $response = $this->withSession(['success' => $message])->get('/')->assertOk();
        $html = $response->getContent();

        $this->assertStringNotContainsString($message, $html);
        $this->assertSame(['authenticated' => false], $this->scriptConfig($html, 'atorit-header-config'));
        $config = $this->scriptConfig($html, 'atorit-global-config');
        $this->assertContains(['type' => 'success', 'message' => $message], $config['flashes']);
        $this->assertArrayNotHasKey('dashboard.matches.respond', $config['routes']);
        foreach (['header-behavior', 'global-behavior', 'home-behavior', 'home-sliders'] as $name) {
            $this->assertStringContainsString('data-atorit-script="' . $name . '"', $html);
        }
        $this->assertStringNotContainsString('data-atorit-script="match-reminders"', $html);
    }

    public function test_authenticated_home_preserves_private_script_configuration(): void
    {
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID));
        $html = $this->get('/')->assertOk()->getContent();
        $header = $this->scriptConfig($html, 'atorit-header-config');
        $this->assertTrue($header['authenticated']);
        $this->assertNotEmpty($header['csrf']);
        $this->assertSame(route('dashboard.push.subscribe', [], false), $header['webPush']['subscribeUrl']);
        $this->assertArrayNotHasKey('private_key', $header['webPush']);
        $this->assertStringContainsString('assets/js/chat-alerts.js', $html);
        $this->assertStringContainsString('assets/js/web-push.js', $html);
        $this->assertSame(route('dashboard.notifications.menu'), $header['routes']['dashboard.notifications.menu']);
        $global = $this->scriptConfig($html, 'atorit-global-config');
        $this->assertSame(route('dashboard.matches.respond'), $global['routes']['dashboard.matches.respond']);
        $this->assertStringContainsString('data-atorit-script="match-reminders"', $html);
    }
}
