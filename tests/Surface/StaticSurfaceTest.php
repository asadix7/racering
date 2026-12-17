<?php

namespace Tests\Surface;

use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Group;
use ReflectionClass;
use ReflectionFunction;
use Tests\Support\Snapshot;
use Tests\TestCase;
use Throwable;

/**
 * How the application is wired, without making a single request (testing plan 6.1).
 * No secret may reach a snapshot: config is recorded as key names, plus the values in CONFIG_VALUES.
 */
#[Group('static')]
class StaticSurfaceTest extends TestCase
{
    use Snapshot;

    /** Config values that are safe to commit. Never add a key, secret, token, password or id here. */
    private const CONFIG_VALUES = [
        'app.env', 'app.debug', 'app.timezone', 'app.locale', 'app.fallback_locale', 'app.cipher',
        'auth.defaults.guard', 'auth.guards.web.driver', 'auth.guards.api.driver', 'auth.providers.users.driver',
        'broadcasting.default', 'cache.default', 'database.default',
        'database.connections.mysql.charset', 'database.connections.mysql.collation',
        'database.connections.mysql.strict', 'database.connections.mysql.engine',
        'filesystems.default', 'filesystems.disks.private.driver', 'filesystems.disks.public.driver',
        'hashing.driver', 'logging.default', 'mail.default', 'payment.default', 'queue.default',
        'session.driver', 'session.lifetime', 'session.expire_on_close', 'session.encrypt',
        'session.same_site', 'session.secure', 'session.http_only', 'session.path',
        'jwt.algo', 'jwt.ttl', 'jwt.refresh_ttl', 'jwt.blacklist_enabled',
    ];

    /** Subtrees filled from database rows at boot; their inner keys are content, not config shape. */
    private const CONFIG_DATA = ['app.theme', 'app.nav-menu', 'app.shortcodes'];

    private const ABSTRACTS = [
        \Illuminate\Contracts\Http\Kernel::class,
        \Illuminate\Contracts\Console\Kernel::class,
        \Illuminate\Contracts\Debug\ExceptionHandler::class,
        'auth', 'auth.driver', 'cache', 'cache.store', 'db', 'db.connection', 'encrypter', 'events',
        'files', 'filesystem.disk', 'hash', 'log', 'mail.manager', 'queue', 'queue.connection', 'redirect',
        'router', 'session', 'session.store', 'translator', 'url', 'validator', 'view',
        \Illuminate\Contracts\Auth\Access\Gate::class,
        \Illuminate\Contracts\Broadcasting\Broadcaster::class,
        \Illuminate\Contracts\Notifications\Dispatcher::class,
        \Laravel\Socialite\Contracts\Factory::class,
        'shetabit-payment',
        \App\Services\SMSService::class,
        \App\Notifications\Channels\SmsChannel::class,
        \App\Competition\Commands\CommandHandler::class,
        'FrontendCommands', 'BaseCompetitionCommands', 'BaseMatchCommands', 'WithdrawTournamentCommands',
        \App\Competition\CompetitionDependencies::class,
        \App\Services\CompetitionService::class,
        \App\Services\Order\OrderService::class,
        \App\Services\DiscountService::class,
        \App\Services\Payment\WalletPayment::class,
        \App\Services\Payment\GatewayPayment::class,
        \App\Services\Ticket\TicketServiceInterface::class,
        \App\Services\Complaint\ComplaintServiceInterface::class,
        \App\Services\WinnerRulesManager::class,
        \App\Services\UserReport\Interfaces\UserReportCommandInterface::class,
        \App\Services\UserReport\Interfaces\UserReportQueryInterface::class,
        \App\Services\UserReport\Interfaces\UserReportRepositoryInterface::class,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // AppServiceProvider swallows database errors; without this a half-booted app could become the baseline.
        $this->assertTrue((bool) config('app.cached'), 'Options were not loaded. Run migrate:fresh --seed --seeder=TestBaselineSeeder first.');
    }

    #[Group('INF-01')]
    #[Group('AUTH-05')]
    public function test_routes_match_the_snapshot(): void
    {
        $router = $this->app['router'];
        $routes = [];

        // Registration order is kept: it decides which route wins (e.g. /api/{slug}).
        foreach ($router->getRoutes()->getRoutes() as $route) {
            $action = $route->getActionName();
            $wheres = $route->wheres;
            ksort($wheres);

            $routes[] = array_filter([
                'method'     => implode('|', array_diff($route->methods(), ['HEAD'])),
                'uri'        => $route->uri(),
                'domain'     => $route->getDomain(),
                'name'       => $route->getName(),
                'action'     => $action === 'Closure' ? $this->describeCallable($route->getAction('uses')) : $action,
                'middleware' => array_map(
                    fn ($m) => is_string($m) ? $m : $this->describeCallable($m),
                    array_values($router->gatherRouteMiddleware($route))
                ),
                'where'      => $wheres,
            ], fn ($value) => $value !== null && $value !== []);
        }

        $this->assertNotEmpty($routes);
        $this->assertMatchesSnapshot('routes', $routes, ['INF-01', 'AUTH-05']);
    }

    #[Group('JOB-01')]
    #[Group('JOB-02')]
    #[Group('JOB-03')]
    #[Group('JOB-04')]
    #[Group('JOB-05')]
    #[Group('JOB-06')]
    public function test_schedule_matches_the_snapshot(): void
    {
        // The console kernel registers the schedule when it boots for a command.
        $this->app->make(ConsoleKernel::class)->all();

        $events = [];
        foreach ($this->app->make(Schedule::class)->events() as $event) {
            $command = $event instanceof CallbackEvent
                ? (class_exists((string) $event->description) ? "job {$event->description}" : 'closure')
                : trim(preg_replace("/^.*?artisan'?\s+/", '', (string) $event->command));

            $events[] = [
                'command'              => $command,
                'expression'           => $event->expression,
                'without_overlapping'  => (bool) $event->withoutOverlapping,
                'on_one_server'        => (bool) $event->onOneServer,
                'even_in_maintenance'  => (bool) $event->evenInMaintenanceMode,
                'timezone'             => $event->timezone instanceof \DateTimeZone ? $event->timezone->getName() : $event->timezone,
            ];
        }

        $this->assertNotEmpty($events);
        $this->assertMatchesSnapshot('schedule', $events, ['JOB-01', 'JOB-02', 'JOB-03', 'JOB-04', 'JOB-05', 'JOB-06']);
    }

    #[Group('INF-01')]
    #[Group('NOT-01')]
    public function test_events_listeners_and_observers_match_the_snapshot(): void
    {
        $events = [];
        foreach (Event::getRawListeners() as $event => $listeners) {
            // observers appear here as "eloquent.<event>: <model>"
            $events[$event] = array_map(fn ($listener) => $this->describeCallable($listener), array_values($listeners));
        }

        $this->assertNotEmpty($events);
        $this->assertMatchesSnapshot('events', $events, ['INF-01', 'NOT-01']);
    }

    #[Group('INF-01')]
    public function test_morph_map_matches_the_snapshot(): void
    {
        $this->assertMatchesSnapshot('morph-map', Relation::morphMap(), ['INF-01']);
    }

    #[Group('INF-01')]
    #[Group('AUTH-05')]
    public function test_config_shape_matches_the_snapshot(): void
    {
        $keys = [];
        $this->collectKeys(config()->all(), '', $keys);
        sort($keys);

        $values = [];
        foreach (self::CONFIG_VALUES as $key) {
            $values[$key] = config()->has($key) ? config($key) : '(not set)';
        }

        $csrf = (new ReflectionClass(VerifyCsrfToken::class))->getDefaultProperties()['except'];

        $this->assertMatchesSnapshot('config-shape', [
            'keys'        => $keys,
            'values'      => $values,
            'csrf_except' => $csrf,
        ], ['INF-01', 'AUTH-05']);
    }

    #[Group('INF-01')]
    public function test_container_bindings_match_the_snapshot(): void
    {
        $bindings = [];
        foreach (self::ABSTRACTS as $abstract) {
            try {
                $resolved = $this->app->make($abstract);
                $bindings[$abstract] = is_object($resolved) ? $this->className($resolved) : get_debug_type($resolved);
            } catch (Throwable $e) {
                $bindings[$abstract] = 'CANNOT RESOLVE: ' . $this->className($e);
            }
        }

        $this->assertMatchesSnapshot('container', $bindings, ['INF-01']);
    }

    #[Group('INF-01')]
    #[Group('INF-03')]
    public function test_locked_package_versions_match_the_snapshot(): void
    {
        $lock = $this->readJson('composer.lock');
        $composer = [];
        foreach (['packages' => 'require', 'packages-dev' => 'require-dev'] as $section => $label) {
            foreach ($lock[$section] ?? [] as $package) {
                $composer[$label][$package['name']] = $package['version'];
            }
        }

        $manifest = $this->readJson('package.json');
        $npmLock = $this->readJson('package-lock.json')['packages'] ?? [];
        $npm = [];
        foreach (['dependencies', 'devDependencies'] as $section) {
            foreach (array_keys($manifest[$section] ?? []) as $name) {
                $npm[$section][$name] = $npmLock["node_modules/{$name}"]['version'] ?? '(not in lock file)';
            }
        }

        $this->assertNotEmpty($composer);
        $this->assertMatchesSnapshot('packages', ['composer' => $composer, 'npm' => $npm], ['INF-01', 'INF-03']);
    }

    #[Group('INF-01')]
    public function test_environment_summary_matches_the_snapshot(): void
    {
        Artisan::call('about', ['--json' => true]);
        $about = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        // "cache" and "storage" sections depend on what was run on this machine; paths and URLs are left out.
        $environment = array_intersect_key($about['environment'], array_flip([
            'application_name', 'laravel_version', 'php_version', 'environment', 'debug_mode',
            'maintenance_mode', 'timezone', 'locale',
        ]));
        // PHP patch releases are supplied by the base image and should not churn this contract.
        if (isset($environment['php_version'])) {
            $environment['php_version'] = preg_replace('/^(\\d+\\.\\d+)\\.\\d+.*$/', '$1.x', (string) $environment['php_version']);
        }

        $this->assertMatchesSnapshot('about', [
            'environment' => $environment,
            'drivers' => $about['drivers'],
        ], ['INF-01']);
    }

    private function collectKeys(array $config, string $prefix, array &$keys): void
    {
        foreach ($config as $key => $value) {
            // numeric keys are list items (values), not names
            if (is_int($key)) {
                continue;
            }
            $path = $prefix === '' ? $key : "{$prefix}.{$key}";
            $keys[] = $path;
            if (is_array($value) && !in_array($path, self::CONFIG_DATA, true)) {
                $this->collectKeys($value, $path, $keys);
            }
        }
    }

    private function readJson(string $file): array
    {
        return json_decode(file_get_contents(base_path($file)), true, 512, JSON_THROW_ON_ERROR);
    }

    private function className(object $object): string
    {
        $class = get_class($object);

        // anonymous class names carry a path and an address
        return str_contains($class, '@anonymous') ? strstr($class, "\0", true) : $class;
    }

    /** A stable name for a listener: class@method, or the file a closure is written in (no line numbers). */
    private function describeCallable(mixed $callable): string
    {
        if (is_string($callable)) {
            return $callable;
        }
        if (is_array($callable)) {
            $target = is_object($callable[0]) ? $this->className($callable[0]) : $callable[0];

            return $target . '@' . ($callable[1] ?? 'handle');
        }
        if ($callable instanceof \Closure) {
            $reflection = new ReflectionFunction($callable);
            $file = str_replace(base_path() . '/', '', (string) $reflection->getFileName());

            return "Closure in {$file}";
        }

        return is_object($callable) ? $this->className($callable) : get_debug_type($callable);
    }
}
