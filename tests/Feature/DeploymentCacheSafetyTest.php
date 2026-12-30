<?php

namespace Tests\Feature;

use Symfony\Component\Process\Process;
use Tests\TestCase;

class DeploymentCacheSafetyTest extends TestCase
{
    public function test_startup_script_is_valid_shell_and_never_flushes_application_cache(): void
    {
        $path = base_path('scripts/post-start.sh');
        $syntax = new Process(['/bin/sh', '-n', $path]);
        $syntax->mustRun();

        $script = file_get_contents($path);
        $commands = preg_replace('/^\s*#.*$/m', '', $script);
        $this->assertDoesNotMatchRegularExpression('/\b(?:optimize:clear|cache:clear|schedule:clear-cache|FLUSHDB|FLUSHALL)\b/i', $commands);

        // Restrict the startup Artisan chain to known local artifact operations.
        $this->assertSame(1, preg_match("/su -s \/bin\/sh www-data -c '([^']+)'/", $commands, $matches));
        $this->assertSame([
            'php artisan config:clear',
            'php artisan route:clear',
            'php artisan event:clear',
            'php artisan view:clear',
            'php artisan clear-compiled',
            'php artisan optimize --except=config,routes',
        ], explode(' && ', $matches[1]));
        $this->assertStringContainsString('/bin/sh /var/www/bin/build-modern-ui', $commands);
    }
}
