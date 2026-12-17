<?php

namespace App\Console\Commands;

use App\Services\Database\LegacyDataImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDOException;
use Throwable;

class ImportLegacyData extends Command
{
    protected $signature = 'legacy:import
                            {source : Restored legacy database on the same MySQL server}
                            {target : Destination database (must match the application connection)}
                            {--apply : Replace destination business rows and commit}';

    protected $description = 'Plan or apply a controlled cross-database legacy data import';

    public function handle(): int
    {
        try {
            $connection = DB::connection();
            if ($connection->getDriverName() !== 'mysql') {
                $this->error('MySQL is required.');

                return self::FAILURE;
            }
            $pdo = $connection->getPdo();
            $source = (string) $this->argument('source');
            $target = (string) $this->argument('target');
            if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== $target) {
                $this->error('Target must match the application database; no changes made.');

                return self::FAILURE;
            }
            $importer = new LegacyDataImporter($pdo, $source, $target);
            $plan = $importer->plan();
            $this->table(['Table', 'Action', 'Source rows', 'Target rows', 'Notes'], array_map(
                fn ($table, $item) => [$table, $item['action'], $item['source'] ?? '-', $item['target'] ?? '-', implode('; ', $item['notes'])],
                array_keys($plan),
                array_values($plan),
            ));
            if (!$this->option('apply')) {
                $this->info('Read-only plan. Add --apply to replace destination business rows.');

                return self::SUCCESS;
            }

            $this->warn('Applying replacement. Keep web access, workers, scheduler and outbound integrations isolated.');
            $importer->apply(fn ($table, $message) => $this->line("{$table}: {$message}"));
            $this->info('Committed. Row counts, destination foreign keys and monetary values verified.');
            $this->warn('Before opening the site: review options, sanitize test data, clear caches, and secure imported chat/identity files.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            // Do not print raw database queries or values on a shared terminal.
            $this->error($exception instanceof PDOException
                ? 'Database access failed (MySQL error ' . ($exception->errorInfo[1] ?? $exception->getCode()) . '). Check credentials and SELECT access to the restored schema.'
                : $exception->getMessage());

            return self::FAILURE;
        }
    }
}
