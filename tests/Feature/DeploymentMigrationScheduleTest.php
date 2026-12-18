<?php

namespace Tests\Feature;

use App\Jobs\SendInactiveUserNotificationJob;
use App\Jobs\UpdateCompetitionStatusJob;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Tests\TestCase;

class DeploymentMigrationScheduleTest extends TestCase
{
    public function test_schema_migrations_are_not_recurring_application_jobs(): void
    {
        $this->app->make(ConsoleKernel::class)->all();

        $events = collect($this->app->make(Schedule::class)->events());
        $commands = $events->map(fn ($event) => (string) $event->command);

        $this->assertNotEmpty($events);
        $this->assertFalse($commands->contains(fn ($command) => preg_match('/\bmigrate\b/', $command) === 1));

        foreach (['sitemap:generate --ping', 'orders:expire-pending', 'matches:auto-confirm'] as $expected) {
            $this->assertTrue($commands->contains(fn ($command) => str_contains($command, $expected)), $expected);
        }

        foreach ([UpdateCompetitionStatusJob::class, SendInactiveUserNotificationJob::class] as $job) {
            $this->assertTrue($events->contains(fn ($event) => $event->description === $job), $job);
        }
    }

    public function test_heavy_tasks_run_daily_without_overlap(): void
    {
        $this->app->make(ConsoleKernel::class)->all();

        $events = collect($this->app->make(Schedule::class)->events());
        $sitemap = $events->first(fn ($event) => str_contains((string) $event->command, 'sitemap:generate --ping'));
        $charts = $events->first(fn ($event) => $event->description === 'charts:refresh-monthly');

        $this->assertNotNull($sitemap);
        $this->assertNotNull($charts);
        $this->assertSame('0 3 * * *', $sitemap->expression);
        $this->assertSame('0 4 * * *', $charts->expression);
        $this->assertTrue($sitemap->withoutOverlapping);
        $this->assertTrue($charts->withoutOverlapping);
    }
}
