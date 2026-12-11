<?php

namespace Tests\Surface;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\RouteParams;
use Tests\TestCase;

/** tests/feature-map.php must cover every route and view, so nothing goes untracked. */
#[Group('surface')]
#[Group('static')]
#[Group('INF-07')]
class FeatureMapTest extends TestCase
{
    public function test_every_route_has_a_feature_id(): void
    {
        $mapped = array_keys($this->map()['routes']);
        $routes = array_map(RouteParams::key(...), iterator_to_array(Route::getRoutes()->getIterator()));

        $this->assertSame([], array_values(array_diff($routes, $mapped)), 'Routes missing from tests/feature-map.php');

        // The _ignition routes exist only where development packages are installed.
        $stale = array_filter(array_diff($mapped, $routes), fn (string $key) => !str_contains($key, '/_ignition/'));
        $this->assertSame([], array_values($stale), 'tests/feature-map.php lists routes that no longer exist');
    }

    public function test_every_view_has_a_feature_id(): void
    {
        $keys = array_keys($this->map()['views']);
        $unmapped = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)) as $file) {
            if (!str_ends_with($file->getFilename(), '.php')) {
                continue;
            }
            $view = preg_replace('/(\.blade)?\.php$/', '', 'resources/views' . substr($file->getPathname(), strlen(resource_path('views'))));
            if (!array_filter($keys, fn (string $key) => $view === $key || str_starts_with($view, "{$key}/"))) {
                $unmapped[] = $view;
            }
        }

        sort($unmapped);
        $this->assertSame([], $unmapped, 'Views missing from tests/feature-map.php');
    }

    public function test_every_feature_id_exists_in_the_catalog(): void
    {
        preg_match_all('/^(?:\*\*|\| *)([A-Z]+-\d{2})\b/m', file_get_contents(base_path('docs/feature-catalog.md')), $found);
        $map = $this->map();
        $used = array_unique(array_merge(...array_values($map['routes']), ...array_values($map['views'])));

        $this->assertNotEmpty($found[1]);
        $this->assertSame([], array_values(array_diff($used, $found[1])), 'Unknown feature IDs in tests/feature-map.php');
    }

    private function map(): array
    {
        return require base_path('tests/feature-map.php');
    }
}
