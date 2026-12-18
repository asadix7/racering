<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Broadcast;
use Tests\Support\Seeded;
use Tests\TestCase;

class RealtimeChannelAuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Real Pusher signing, but no external HTTP call is needed for authorization.
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.key' => 'realtime-test-key',
            'broadcasting.connections.pusher.secret' => 'realtime-test-secret',
            'broadcasting.connections.pusher.app_id' => 'realtime-test-app',
            'broadcasting.connections.pusher.options' => ['host' => '127.0.0.1', 'port' => 8080, 'scheme' => 'http', 'useTLS' => false],
        ]);
        Broadcast::purge('pusher');
        require base_path('routes/channels.php');
    }

    public function test_guest_cannot_authorize_private_or_presence_channels(): void
    {
        foreach (['private-App.Models.User.' . Seeded::MEMBER_ID, 'private-iChat.' . Seeded::MEMBER_ID, 'presence-online'] as $channel) {
            $this->postJson('/broadcasting/auth', ['channel_name' => $channel, 'socket_id' => '123.456'])
                ->assertForbidden();
        }
    }

    public function test_member_can_sign_only_their_own_private_channels(): void
    {
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID));

        foreach (['private-App.Models.User.', 'private-iChat.'] as $prefix) {
            $channel = $prefix . Seeded::MEMBER_ID;
            $signature = hash_hmac('sha256', '123.456:' . $channel, 'realtime-test-secret');

            $this->postJson('/broadcasting/auth', ['channel_name' => $channel, 'socket_id' => '123.456'])
                ->assertOk()->assertJsonPath('auth', 'realtime-test-key:' . $signature);

            foreach ([(string) Seeded::VERIFIED_ID, Seeded::MEMBER_ID . 'invalid', '0' . Seeded::MEMBER_ID] as $otherId) {
                $this->postJson('/broadcasting/auth', ['channel_name' => $prefix . $otherId, 'socket_id' => '123.456'])
                    ->assertForbidden();
            }
        }

        $response = $this->postJson('/broadcasting/auth', ['channel_name' => 'presence-online', 'socket_id' => '123.456'])
            ->assertOk()->assertJsonStructure(['auth', 'channel_data']);
        $data = json_decode($response->json('channel_data'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame((string) Seeded::MEMBER_ID, (string) $data['user_id']);
        $this->assertSame(['id' => Seeded::MEMBER_ID], $data['user_info']);
    }
}
