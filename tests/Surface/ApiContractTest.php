<?php

namespace Tests\Surface;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\Seeded;
use Tests\Support\Snapshot;
use Tests\Surface\Concerns\DescribesOutput;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * Shape of every /api/* response: status, keys and types (testing plan 6.4).
 * Each call runs on a freshly booted application inside a transaction that is rolled back.
 * A 500 in a snapshot is current behaviour that is broken, not expected.
 */
class ApiContractTest extends TestCase
{
    use DescribesOutput;
    use Snapshot;

    private const CHAT_MESSAGE = '00000000-0000-4000-8000-000000000c02';

    /** Numbers worth recording as values: they come straight from the seed. */
    private const VALUE_KEYS = ['total', 'per_page', 'current_page', 'last_page'];

    /**
     * file => "METHOD route-uri" => [features, who calls, url, body]
     * who: null = guest, "jwt:<username>" = bearer token, "web:<username>" = session.
     * A "#label" suffix on the key adds a second call to the same route.
     */
    private static function calls(): array
    {
        $member = 'jwt:' . Seeded::MEMBER;
        $organizer = 'jwt:' . Seeded::ORGANIZER;
        $web = 'web:' . Seeded::MEMBER;
        $blog = Seeded::BLOG_PUBLISHED_SLUG;
        $chat = 'User_' . Seeded::VERIFIED_ID;

        return [
            'public' => [
                'GET api'                            => [['API-03', 'PUB-01'], null, '/api'],
                'GET api/tournaments'                => [['API-03', 'PUB-02'], null, '/api/tournaments'],
                'GET api/tournaments/search'         => [['API-03', 'PUB-02'], null, '/api/tournaments/search?search=test'],
                'GET api/tournaments/{slug}'         => [['API-03', 'PUB-02'], null, '/api/tournaments/test-open'], // KB-19: method missing
                'POST api/tournaments/{id}/action'   => [['API-03', 'PUB-02'], null, '/api/tournaments/3/action'],  // KB-19: method missing
                'GET api/countries'                  => [['API-02'], null, '/api/countries'],
                'GET api/provinces'                  => [['API-02'], null, '/api/provinces?country_id=1'],
                'GET api/cities'                     => [['API-02'], null, '/api/cities?province_id=1'],
                'GET api/users/search'               => [['API-02', 'PUB-07'], null, '/api/users/search?q=test'],
                'GET api/games'                      => [['API-02', 'PUB-04'], null, '/api/games'],
                'GET api/games/{game_id}'            => [['API-02', 'PUB-04'], null, '/api/games/1'],
                'GET api/games/{game_id}/categories' => [['API-02', 'PUB-04'], null, '/api/games/1/categories'],
                'GET api/blog'                       => [['API-03', 'CNT-01'], null, '/api/blog'],
                'GET api/blog/{slug}'                => [['API-03', 'CNT-01'], null, "/api/blog/{$blog}"],
                'GET api/blog/{slug}/comments'       => [['API-03', 'CNT-02'], null, "/api/blog/{$blog}/comments"],
                'GET api/{slug}'                     => [['API-03', 'PUB-08'], null, '/api/' . Seeded::PAGE_SLUG],
            ],
            'jwt' => [
                'POST api/register'                    => [['API-01'], null, '/api/register', []],
                'POST api/register/verify'             => [['API-01'], null, '/api/register/verify', []],
                'POST api/login'                       => [['API-01'], null, '/api/login', ['username' => Seeded::MEMBER, 'password' => Seeded::PASSWORD]],
                'POST api/login#wrong password'        => [['API-01'], null, '/api/login', ['username' => Seeded::MEMBER, 'password' => 'wrong-password']],
                'POST api/login#empty'                 => [['API-01'], null, '/api/login', []],
                'POST api/logout'                      => [['API-01'], $member, '/api/logout', []],
                'GET api/user'                         => [['API-01'], $member, '/api/user'],
                'GET api/dashboard/settings'           => [['API-04', 'ACC-02'], $member, '/api/dashboard/settings'],
                'GET api/competitions'                 => [['API-04', 'TRN-01'], $organizer, '/api/competitions'],
                'GET api/competitions/{slug}'          => [['API-04', 'TRN-01'], $organizer, '/api/competitions/test-open'],
                'POST api/blog/{slug}/comments'        => [['API-04', 'CNT-02'], $member, "/api/blog/{$blog}/comments", ['content' => 'دیدگاه تازه']],
                'GET api/blog/{slug}/report'           => [['API-04', 'COM-07'], $member, "/api/blog/{$blog}/report"],
                'DELETE api/blog/delete/{commentId}'   => [['API-04', 'CNT-02'], $member, '/api/blog/delete/' . Seeded::COMMENT_ID],
            ],
            'session' => [
                // POST on purpose: a GET to a one-segment /api/* path never reaches these routes,
                // because /api/{slug} in routes/api.php is registered first and answers 404.
                'GET api/toggleLike#shadowed'          => [['COM-03'], $web, '/api/toggleLike?type=Tweet&id=1'],
                'POST api/pay'                         => [['PAY-01'], $web, '/api/pay', []],
                'POST api/pay/{order_id}/complete'     => [['PAY-05'], $web, '/api/pay/999999/complete', []],
                'POST api/reportcomment'               => [['COM-07'], $web, '/api/reportcomment', []],
                'POST api/save'                        => [['COM-03'], $web, '/api/save', ['type' => 'BlogPost', 'id' => 1]],
                'POST api/vote'                        => [['COM-03', 'CNT-03'], $web, '/api/vote', ['type' => 'FAQ', 'id' => 1, 'value' => '1']],
                'POST api/rate'                        => [['COM-03'], $web, '/api/rate', ['type' => 'BlogPost', 'id' => 1, 'value' => '5']],
                'POST api/toggleLike'                  => [['COM-03'], $web, '/api/toggleLike', ['type' => 'Tweet', 'id' => 1]],
                'POST api/toggleDislike'               => [['COM-03'], $web, '/api/toggleDislike', ['type' => 'Tweet', 'id' => 1]],
                'POST api/toggleFollow'                => [['COM-04'], $web, '/api/toggleFollow', ['type' => 'User', 'id' => Seeded::VERIFIED_ID]],
                'POST api/unfollow'                    => [['COM-04'], $web, '/api/unfollow', ['type' => 'User', 'id' => Seeded::VERIFIED_ID]],
                'POST api/repost'                      => [['COM-02'], $web, '/api/repost', ['id' => Seeded::TWEET_ID]],
                'GET api/competition-rating/pending'   => [['TRN-14'], $web, '/api/competition-rating/pending'],
                'POST api/competition-rating'          => [['TRN-14'], $web, '/api/competition-rating', []],
                'GET api/chat/search'                  => [['COM-06'], $web, '/api/chat/search?q=' . Seeded::VERIFIED],
                'GET api/chat/list'                    => [['COM-06'], $web, '/api/chat/list'],
                'GET api/chat/fetchMessages'           => [['COM-06'], $web, "/api/chat/fetchMessages?chat_id={$chat}"],
                'GET api/chat/sendMessage'             => [['COM-06'], $web, "/api/chat/sendMessage?chat_id={$chat}&type=text&text=test"],
                'GET api/chat/seenMessage'             => [['COM-06'], 'web:' . Seeded::VERIFIED, '/api/chat/seenMessage?chat_id=User_' . Seeded::MEMBER_ID . '&id=' . self::CHAT_MESSAGE],
                'GET api/chat/deleteMessage'           => [['COM-06'], $web, "/api/chat/deleteMessage?chat_id={$chat}&id=" . self::CHAT_MESSAGE],
                'GET api/chat/archive'                 => [['COM-06'], $web, '/api/chat/archive'], // KB-19: method missing
                'GET api/chat/create/{id}'             => [['COM-06'], $web, '/api/chat/create/' . Seeded::PLAYER_IDS[0]],
            ],
        ];
    }

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        // only ever raises the limit: every call below boots the application again
        if (ini_parse_quantity(ini_get('memory_limit')) !== -1 && ini_parse_quantity(ini_get('memory_limit')) < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');
        }
    }

    public static function files(): array
    {
        return ['public' => ['public'], 'jwt' => ['jwt'], 'session' => ['session']];
    }

    #[Group('API-01')]
    public function test_every_api_route_has_a_contract(): void
    {
        $listed = [];
        foreach (self::calls() as $calls) {
            foreach (array_keys($calls) as $key) {
                $listed[strtok($key, '#')] = true;
            }
        }

        $missing = [];
        foreach ($this->app['router']->getRoutes()->getRoutes() as $route) {
            $uri = rtrim($route->uri(), '/');
            if ($uri !== 'api' && !str_starts_with($uri, 'api/')) {
                continue;
            }
            $methods = array_diff($route->methods(), ['HEAD']);
            if (!array_filter($methods, fn ($method) => isset($listed["{$method} {$uri}"]))) {
                $missing[] = implode('|', $methods) . " {$uri}";
            }
        }

        $this->assertSame([], $missing, 'Add these routes to ApiContractTest::calls().');
    }

    #[DataProvider('files')]
    #[Group('API-01')]
    #[Group('API-02')]
    #[Group('API-03')]
    #[Group('API-04')]
    #[Group('PAY-01')]
    #[Group('COM-03')]
    #[Group('COM-06')]
    public function test_api_response_shapes_match_the_snapshot(string $file): void
    {
        $result = [];
        $features = [];

        foreach (self::calls()[$file] as $key => $call) {
            [$callFeatures, $who, $url] = $call;
            $method = strtok($key, ' ');
            $features = array_merge($features, $callFeatures);

            $entry = ['features' => $callFeatures, 'response' => $this->perform($method, $url, $call[3] ?? [], $who)];
            if ($who !== null) {
                // the same request without logging in: losing this protection must show up
                $entry['as_guest'] = $this->perform($method, $url, $call[3] ?? [], null, statusOnly: true);
            }
            $result[$key] = $entry;
        }

        $features = array_values(array_unique($features));
        sort($features);
        $this->assertMatchesSnapshot("api/{$file}", $result, $features);
    }

    private function perform(string $method, string $url, array $body, ?string $who, bool $statusOnly = false): array
    {
        Carbon::setTestNow();
        // release the previous application; dozens of boots otherwise exceed PHP's default 128M
        $this->app->flush();
        gc_collect_cycles();
        $this->refreshApplication();
        Carbon::setTestNow('2026-02-01 12:00:00');
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        // requests write logs and uploads; keep them out of the project's storage/ folder
        $this->app->useStoragePath('/tmp/atorit-surface-storage');
        \Illuminate\Support\Facades\Notification::fake();
        DB::beginTransaction();

        try {
            $headers = ['Accept' => 'application/json'];
            if ($who !== null) {
                [$guard, $username] = explode(':', $who);
                $user = User::query()->where('username', $username)->firstOrFail();
                if ($guard === 'jwt') {
                    $headers['Authorization'] = 'Bearer ' . JWTAuth::fromUser($user);
                } else {
                    $this->actingAs($user);
                }
            }
            $this->flushHeaders();

            $response = $this->json($method, $url, $body, $headers);

            return $this->describeResponse($response, $statusOnly);
        } finally {
            DB::rollBack();
            DB::disconnect();
            Carbon::setTestNow();
        }
    }

    private function describeResponse(TestResponse $response, bool $statusOnly): array
    {
        $result = ['status' => $response->getStatusCode()];

        if ($response->isRedirection()) {
            $result['redirect'] = $this->stable((string) $response->headers->get('Location'));
        }
        if ($response->getStatusCode() >= 500 && $response->exception) {
            $result['exception'] = get_class($response->exception);
        }
        if ($statusOnly || $response->isRedirection()) {
            return $result;
        }

        $content = (string) $response->baseResponse->getContent();
        $json = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $result['body'] = $content === '' ? 'empty' : 'not JSON (' . strtok((string) $response->headers->get('Content-Type'), ';') . ')';
        } elseif ($response->getStatusCode() >= 500) {
            // the framework's debug dump, which changes with every framework release
            $result['body'] = 'error page';
        } else {
            $result['body'] = $this->shape($json);
            $values = $this->stableValues($json);
            if ($values !== []) {
                $result['values'] = $values;
            }
        }

        return $result;
    }

    private function stableValues(mixed $json, string $path = ''): array
    {
        $values = [];
        if (is_array($json) && !array_is_list($json)) {
            foreach ($json as $key => $value) {
                $at = ltrim("{$path}.{$key}", '.');
                if (in_array($key, self::VALUE_KEYS, true) && !is_array($value)) {
                    $values[$at] = $value;
                } elseif (is_array($value)) {
                    $values += $this->stableValues($value, $at);
                }
            }
        }

        return $values;
    }
}
