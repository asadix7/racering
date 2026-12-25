<?php

namespace Tests\Surface;

use App\Events\CompetitionUpdated;
use App\Events\MessageSeen;
use App\Events\NotificationInboxChanged;
use App\Events\messageSent;
use App\Models\Message;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Broadcast;
use PHPUnit\Framework\Attributes\Group;
use ReflectionClass;
use ReflectionProperty;
use Tests\Support\Seeded;
use Tests\Support\Snapshot;
use Tests\Surface\Concerns\DescribesOutput;
use Tests\TestCase;

/** Rendered mail views and the websocket events the browser listens for (testing plan 6.4). */
class MailAndBroadcastContractTest extends TestCase
{
    use DescribesOutput;
    use Snapshot;

    private const MAIL = [
        'otp'            => ['name' => 'کاربر آزمایشی', 'code' => '1234'],
        'reset_password' => ['name' => 'کاربر آزمایشی', 'link' => 'http://localhost/password/reset/test-token'],
        'verify_code'    => ['code' => '1234'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-02-01 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    #[Group('AUTH-02')]
    #[Group('AUTH-03')]
    #[Group('NOT-04')]
    public function test_mail_views_match_the_snapshot(): void
    {
        $files = array_map(fn ($f) => basename($f, '.blade.php'), glob(resource_path('views/mail/*.blade.php')));
        sort($files);
        $this->assertSame(array_keys(self::MAIL), $files, 'Add fixture data for the new mail view to MAIL.');

        foreach (self::MAIL as $view => $data) {
            $html = view("mail.{$view}", $data)->render();
            preg_match_all('/\b(?:href|src)="([^"]*)"/', $html, $links);

            $body = preg_replace(['#<head\b.*?</head>#is', '#<!--.*?-->#s'], ' ', $html);
            $text = [];
            foreach (preg_split('/<[^>]+>/', $body) as $piece) {
                $piece = $this->stable(str_replace("\u{00A0}", ' ', html_entity_decode($piece, ENT_QUOTES | ENT_HTML5)));
                if ($piece !== '') {
                    $text[] = $piece;
                }
            }

            $this->assertMatchesSnapshot("mail/{$view}", [
                'text'  => $text,
                'links' => $this->stable($links[1]),
            ], ['AUTH-02', 'AUTH-03', 'NOT-04']);
        }
    }

    #[Group('TRN-15')]
    #[Group('COM-06')]
    #[Group('INF-05')]
    public function test_broadcast_events_and_channels_match_the_snapshot(): void
    {
        $fixtures = [
            \App\Events\TeamDashboardUpdated::class => fn () => new \App\Events\TeamDashboardUpdated([Seeded::MEMBER_ID]),
            \App\Events\TeamPublicUpdated::class => fn () => new \App\Events\TeamPublicUpdated('01J00000000000000000000000'),
            CompetitionUpdated::class => fn () => new CompetitionUpdated(Seeded::COMPETITION_OPEN, ['bracket', 'results']),
            NotificationInboxChanged::class => fn () => new NotificationInboxChanged(Seeded::MEMBER_ID),
            MessageSeen::class        => fn () => new MessageSeen(Seeded::MEMBER_ID, '00000000-0000-4000-8000-000000000c02', Seeded::CHAT_UUID),
            messageSent::class        => fn () => new messageSent(Seeded::VERIFIED_ID, Message::findOrFail('00000000-0000-4000-8000-000000000c02')),
        ];

        $broadcast = [];
        $notBroadcast = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path('Events'), \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $class = 'App\\Events\\' . str_replace('/', '\\', substr($file->getPathname(), strlen(app_path('Events')) + 1, -4));
            if (!class_exists($class)) {
                continue;
            }
            if (is_subclass_of($class, ShouldBroadcast::class)) {
                $this->assertArrayHasKey($class, $fixtures, "Add a fixture for the new broadcast event {$class}.");
                $broadcast[$class] = $this->describeBroadcast($fixtures[$class]());
            } elseif (method_exists($class, 'broadcastOn')) {
                // has a broadcastOn() method but never reaches the websocket server
                $notBroadcast[] = $class;
            }
        }
        sort($notBroadcast);

        $channels = Broadcast::driver()->getChannels()->keys()->all();
        sort($channels);

        $this->assertMatchesSnapshot('broadcasts', [
            'events'                      => $broadcast,
            'declare_a_channel_but_never_broadcast' => $notBroadcast,
            'authorised_channels'         => $channels,
        ], ['TRN-15', 'COM-06', 'INF-05']);
    }

    private function describeBroadcast(object $event): array
    {
        if (method_exists($event, 'broadcastWith')) {
            $payload = $event->broadcastWith();
        } else {
            // same rule the framework applies: public properties, minus the socket id
            $payload = [];
            foreach ((new ReflectionClass($event))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
                $value = $property->getValue($event);
                $payload[$property->getName()] = $value instanceof Arrayable ? $value->toArray() : $value;
            }
            unset($payload['socket']);
        }

        $channels = array_map('strval', \Illuminate\Support\Arr::wrap($event->broadcastOn()));

        return [
            'name'     => method_exists($event, 'broadcastAs') ? $event->broadcastAs() : get_class($event),
            'channels' => $channels,
            'queued'   => !($event instanceof ShouldBroadcastNow),
            'payload'  => $this->shape(json_decode(json_encode($payload), true)),
        ];
    }
}
