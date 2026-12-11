<?php

namespace Tests\Surface;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Database\Query\Grammars\MySqlGrammar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Monolog\Handler\NullHandler;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PageFingerprint;
use Tests\Support\RouteParams;
use Tests\Support\Snapshot;
use Tests\TestCase;

/**
 * Every route, requested for real against the baseline database (testing plan, 6.2 and 6.3).
 *
 *  route-matrix.json         every GET route x every role: status, redirect, exception, query count
 *  route-matrix-writes.json  every POST/PUT/PATCH/DELETE route as a guest with an empty body
 *  pages.json                fingerprint of every HTML 200 page in the matrix
 *
 * The snapshots record what happens now. A cell marked KNOWN-BROKEN is a defect, not an expectation.
 * Each cell gets a fresh application and a transaction that is rolled back.
 * Needs a freshly seeded database: migrate:fresh --seed --seeder=TestBaselineSeeder.
 *
 * MATRIX_DEBUG=1 prints the message of every server error to stderr.
 */
#[Group('surface')]
#[Group('route-matrix')]
#[Group('AUTH-05')]
class RouteMatrixTest extends TestCase
{
    use Snapshot;

    private const NOW = '2026-01-15 12:00:00';

    /** GET routes that are not requested, with the reason. */
    private const EXCLUDED_GET = [
        '/test'                                => 'writes users.rank (KB-03)',
        '/dev-login/{id}'                      => 'local-only login backdoor',
        '/u/block/{user}'                      => 'state-changing GET: blocks a user (KB-20)',
        '/u/unblock/{user}'                    => 'state-changing GET: unblocks a user (KB-20)',
        '/dashboard/tournaments/cansel/{id}'   => 'state-changing GET: withdraws from a tournament (KB-20)',
        '/dashboard/payments/cancelWithdraws'  => 'state-changing GET: cancels a payout request (KB-20)',
        '/dashboard/ban-users/delete/{id}'     => 'state-changing GET: removes a ban',
        '/admin/tournaments/{id}'              => 'state-changing GET: deletes a tournament (KB-20)',
        '/blog/delete/{commentId}'             => 'state-changing GET: deletes a comment (KB-20)',
        '/dashboard/competitionCoupon/{id}'    => 'state-changing GET: deletes a coupon and refunds it',
        '/dashboard/checkout/request/{user}'   => 'state-changing GET: files a payout request',
        '/dashboard/settings/set-token/{type}' => 'state-changing GET: sends a verification code',
    ];

    /** Server errors already in the known-bug register (testing plan, section 13.1): route => [KB, roles or null for all]. */
    private const REGISTERED_ERRORS = [
        'GET /tournament/{unique_id}/participate'                => ['KB-19', null],
        'GET /api/tournaments/{slug}'                            => ['KB-19', null],
        'POST /api/tournaments/{id}/action'                      => ['KB-19', null],
        'POST /dashboard/tournaments/terms'                      => ['KB-19', null],
        'GET|POST|PUT|PATCH|DELETE|OPTIONS|QUERY /api/chat/archive' => ['KB-19', null],
        'GET /dashboard/tournament'                              => ['KB-15', ['guest']],
        'POST /u/{id}/action'                                    => ['KB-14', ['guest']],
    ];

    /** Server errors that come from the test environment, not necessarily from the code. */
    private const ENVIRONMENT_ERRORS = [
        'GET /admin/visits' => 'no Google Analytics property is configured in tests',
    ];

    protected function setUp(): void
    {
        // Thousands of application boots in one process need more than PHP's default 128M.
        ini_set('memory_limit', '1G');

        parent::setUp();
    }

    public function test_get_routes_for_every_role(): void
    {
        $matrix = [];
        $pages = [];
        $unmapped = [];
        $roles = ['guest' => null] + \Tests\Support\Seeded::roles();

        foreach ($this->routes('GET') as [$key, $uri]) {
            $label = "GET {$uri}";

            if (isset(self::EXCLUDED_GET[$uri])) {
                $matrix[$label] = 'EXCLUDED: ' . self::EXCLUDED_GET[$uri];
                continue;
            }

            $paths = RouteParams::paths($uri);
            if ($paths === null) {
                $unmapped[] = $uri;
                continue;
            }

            foreach ($paths as $variant => $path) {
                $name = $variant === '' ? $label : "{$label} ({$variant})";
                $fingerprints = [];

                foreach ($roles as $role => $username) {
                    [$cell, $response] = $this->request('GET', $path, $username, $key, $role);
                    $matrix[$name][$role] = $cell;

                    if ($fingerprint = PageFingerprint::of($response)) {
                        // Roles that see the same page point at the first one, so a diff shows once.
                        $same = array_search($fingerprint, $fingerprints, true);
                        if ($same === false) {
                            $fingerprints[$role] = $fingerprint;
                            $pages[$name][$role] = $fingerprint;
                        } else {
                            $pages[$name][$role] = "same as {$same}";
                        }
                    }
                }
            }
        }

        $this->assertSame([], $unmapped, 'Add these route parameters to tests/Support/RouteParams.php');

        // Collect both results before failing, so one run shows every change.
        $failures = [];
        foreach ([['route-matrix', $this->keepSimilarQueryCounts('route-matrix', $matrix)], ['pages', $pages]] as [$snapshot, $data]) {
            try {
                $this->assertMatchesSnapshot($snapshot, $data);
            } catch (\PHPUnit\Framework\AssertionFailedError $e) {
                $failures[] = $e;
            }
        }
        if ($failures) {
            throw $failures[0];
        }
    }

    public function test_write_routes_as_a_guest_with_an_empty_body(): void
    {
        $matrix = [];
        $unmapped = [];

        foreach ($this->routes('WRITE') as [$key, $uri, $method]) {
            $label = "{$method} {$uri}";
            $paths = RouteParams::paths($uri);
            if ($paths === null) {
                $unmapped[] = $uri;
                continue;
            }
            $path = reset($paths);

            $matrix[$label] = [
                // CSRF is normally skipped in tests, which shows what authentication and validation do.
                'guest' => $this->request($method, $path, null, $key, 'guest')[0],
                // With CSRF enforced and no token: anything but 419 means the route is exempt.
                'guest_without_csrf_token' => str_starts_with($this->request($method, $path, null, $key, 'guest', true)[0], '419')
                    ? 'blocked (419)' : 'NOT blocked',
            ];
        }

        $this->assertSame([], $unmapped, 'Add these route parameters to tests/Support/RouteParams.php');
        $this->assertMatchesSnapshot('route-matrix-writes', $this->keepSimilarQueryCounts('route-matrix-writes', $matrix));
    }

    /** @return list<array{string,string,string}> [feature-map key, uri, method], sorted by uri */
    private function routes(string $kind): array
    {
        $routes = [];
        foreach (Route::getRoutes() as $route) {
            $uri = '/' . ltrim($route->uri(), '/');
            if (str_starts_with($uri, '/_ignition/')) {
                continue; // development package, not part of the site
            }
            $writes = array_values(array_intersect(['POST', 'PUT', 'PATCH', 'DELETE'], $route->methods()));
            if ($kind === 'GET' && in_array('GET', $route->methods(), true)) {
                $routes[] = [RouteParams::key($route), $uri, 'GET'];
            } elseif ($kind === 'WRITE' && $writes) {
                $routes[] = [RouteParams::key($route), $uri, $writes[0]];
            }
        }
        usort($routes, fn ($a, $b) => [$a[1], $a[2]] <=> [$b[1], $b[2]]);

        return $routes;
    }

    /** @return array{string,TestResponse} the matrix cell and the response */
    private function request(string $method, string $path, ?string $username, string $key, string $role, bool $enforceCsrf = false): array
    {
        $this->freshApplication();

        if ($enforceCsrf) {
            $this->app->bind(VerifyCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends VerifyCsrfToken {
                protected function runningUnitTests()
                {
                    return false;
                }
            });
        }

        DB::beginTransaction();
        $level = ob_get_level();
        try {
            RouteParams::createFixtures();
            if ($username !== null) {
                $this->actingAs(User::where('username', $username)->firstOrFail());
            }

            $queries = 0;
            DB::listen(function () use (&$queries) {
                $queries++;
            });

            mt_srand(1);
            ob_start(); // some code paths echo or dump
            $response = $this->call($method, $path);
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            DB::rollBack(0);
        }

        return [$this->cell($response, $queries, $key, $role), $response];
    }

    private function freshApplication(): void
    {
        if ($this->app) {
            $this->app['db']->disconnect();
            $this->app->flush();
            gc_collect_cycles();
        }
        $this->refreshApplication();
        $this->travelTo(self::NOW);

        Http::preventStrayRequests();
        Mail::fake();
        Notification::fake();

        // Nothing may be written to storage/logs, which the local site shares.
        foreach (array_keys(config('logging.channels')) as $channel) {
            config(["logging.channels.{$channel}" => ['driver' => 'monolog', 'handler' => NullHandler::class]]);
        }

        // "Random order" must give the same page every run.
        $connection = DB::connection();
        $connection->setQueryGrammar(new class($connection) extends MySqlGrammar {
            public function compileRandom($seed)
            {
                return 'RAND(1)';
            }
        });
    }

    private function cell(TestResponse $response, int $queries, string $key, string $role): string
    {
        $status = $response->getStatusCode();
        $cell = (string) $status;

        if ($location = $response->headers->get('Location')) {
            $cell .= ' -> ' . PageFingerprint::url($location);
        }

        $exception = $response->exception;
        if ($exception && $status >= 400) {
            while ($exception instanceof \Illuminate\View\ViewException && $exception->getPrevious()) {
                $exception = $exception->getPrevious();
            }
            $cell .= ' ' . (new \ReflectionClass($exception))->getShortName();
        }

        if ($status >= 500) {
            [$bug, $roles] = self::REGISTERED_ERRORS[$key] ?? [null, null];
            $registered = $bug !== null && ($roles === null || in_array($role, $roles, true));
            $cell .= ' KNOWN-BROKEN ' . match (true) {
                $registered => $bug,
                isset(self::ENVIRONMENT_ERRORS[$key]) => '(' . self::ENVIRONMENT_ERRORS[$key] . ')',
                default => '(not in the bug register yet)',
            };

            if (getenv('MATRIX_DEBUG') === '1' && $exception) {
                fwrite(STDERR, "\n500\t{$key}\t{$role}\t" . get_class($exception) . "\t"
                    . mb_substr(preg_replace('/\s+/', ' ', $exception->getMessage()), 0, 220)
                    . "\t" . str_replace(base_path() . '/', '', $exception->getFile()) . ':' . $exception->getLine());
            }
        }

        return "{$cell} q={$queries}";
    }

    /**
     * Query counts only matter when they move by more than 20% (and more than 2), per the plan.
     * Smaller moves keep the committed number, so they never show up as a change.
     */
    private function keepSimilarQueryCounts(string $snapshot, array $matrix): array
    {
        $file = base_path("tests/__snapshots__/{$snapshot}.json");
        if (!is_file($file) || getenv('UPDATE_SNAPSHOTS') === '1') {
            return $matrix;
        }
        $baseline = json_decode(file_get_contents($file), true)['data'] ?? [];

        foreach ($matrix as $route => $cells) {
            if (!is_array($cells)) {
                continue;
            }
            foreach ($cells as $role => $cell) {
                $old = $baseline[$route][$role] ?? null;
                if (is_string($old)
                    && preg_match('/^(.*) q=(\d+)$/', $cell, $now)
                    && preg_match('/^(.*) q=(\d+)$/', $old, $before)
                    && $now[1] === $before[1]
                    && abs($now[2] - $before[2]) <= max(2, 0.2 * $before[2])) {
                    $matrix[$route][$role] = $old;
                }
            }
        }

        return $matrix;
    }
}
