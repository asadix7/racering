<?php

// CLI-only fixture export, never registered as an HTTP route.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}
require __DIR__.'/../bootstrap.php';
require __DIR__.'/../CreatesApplication.php';
$app = (new class {
    use \Tests\CreatesApplication;
})->createApplication();

\Illuminate\Support\Facades\View::addLocation(base_path('tests/Fixtures'));
$paginator = new \Illuminate\Pagination\LengthAwarePaginator(['sample'], 3, 1, 2, ['path' => '/gallery']);
$output = base_path('build/ci/modern-gallery');
if (!is_dir($output) && !mkdir($output, 0777, true)) {
    throw new RuntimeException('Unable to create gallery output.');
}
foreach (['light', 'dark'] as $theme) {
    $html = view('modern.component-gallery', [
        'theme' => $theme,
        'paginator' => $paginator,
        'date' => '2026-12-20 12:00:00',
        'expiresAt' => now()->addMinutes(10)->toIso8601String(),
    ])->render();
    file_put_contents($output.'/'.$theme.'.html', $html);
}
