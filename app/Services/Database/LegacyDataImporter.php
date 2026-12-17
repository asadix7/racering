<?php

namespace App\Services\Database;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Cross-schema copy on one MySQL connection. No Eloquent events, DDL, or source writes.
 * Run against a quiescent, isolated destination; --apply is a replacement, not a merge.
 */
final class LegacyDataImporter
{
    private const HISTORY = ['migrations', 'migrationsOld'];

    // Runtime credentials, reset/OTP tokens and queued failure payloads stay in the archive.
    private const TRANSIENT = ['password_resets', 'sms_token', 'push_subscriptions', 'failed_jobs', 'sessions', 'jobs', 'job_batches'];

    // Import reviewed content/business settings by key, not environment credentials or URLs.
    private const OPTIONS = [
        'appName', 'appExcerpt', 'appDescription', 'appTags', 'appLogo', 'appSmLogo',
        'appFavicon', 'feePercentage', 'cashBack', 'socials', 'eventPictures',
        'gamePictures', 'blogPostPictures', 'pagePictures', 'userFeatures',
        'commentsAutoConfirm', 'commentsActivate', 'levels', 'themeOptions',
        'require_meli_authentication', 'require_bankCart_authentication',
        'require_bankAccountNumber_authentication', 'require_bankName_authentication',
        'require_bankSheba_authentication', 'require_meliPic_authentication',
        'require_selfiPic_authentication', 'RegularTypes', 'VipTypes', 'regularCapacity',
        'VIPCapacity', 'VIPEliminationCapacity', 'VIPGroupCapacity', 'VIPLeagueCapacity',
        'regularEntryPrice', 'VIPEntryPrice', 'regularMaxAwards', 'VIPMaxAwards',
        'regularMaxMonthlyCompetitions', 'vipMaxMonthlyCompetitions', 'regularCommission',
        'vipCommission', 'SMSCommission', 'cansel_time_range_online',
        'cansel_time_range_offline', 'cansel_site_porsant', 'active_authentication',
    ];

    private const MONEY = [
        'users' => ['wallet'],
        'orders' => ['payed', 'real_amount', 'wallet_used', 'gift_withdraw', 'wallet_share', 'discount'],
        'wallet_transactions' => ['amount'],
        'discount' => ['value'],
        'competition_discount_codes' => ['amount'],
        'site_earn_log' => ['amount'],
        'frozen_assets' => ['amount'],
    ];

    private string $stage = 'planning';

    public function __construct(
        private PDO $pdo,
        private string $source,
        private string $target,
    ) {
        foreach ([$source, $target] as $schema) {
            if (!preg_match('/^[A-Za-z0-9_]+$/D', $schema)
                || in_array(strtolower($schema), ['mysql', 'sys', 'information_schema', 'performance_schema'], true)) {
                throw new RuntimeException('Invalid application database name.');
            }
        }
        if (strcasecmp($source, $target) === 0) {
            throw new RuntimeException('Source and destination must be different databases.');
        }
    }

    private function id(string $name): string
    {
        return chr(96) . str_replace(chr(96), chr(96) . chr(96), $name) . chr(96);
    }

    private function table(string $schema, string $table): string
    {
        return $this->id($schema) . '.' . $this->id($table);
    }

    private function rows(string $sql, array $bindings = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($bindings);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function execute(string $sql, array $bindings = []): void
    {
        $this->pdo->prepare($sql)->execute($bindings);
    }

    private function scalar(string $sql, array $bindings = []): mixed
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($bindings);

        return $statement->fetchColumn();
    }

    private function count(string $schema, string $table): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM ' . $this->table($schema, $table));
    }

    private function schema(string $name): array
    {
        $tables = [];
        foreach ($this->rows(
            "SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
             WHERE BINARY TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME",
            [$name]
        ) as $row) {
            $tables[$row['TABLE_NAME']] = ['engine' => $row['ENGINE'], 'columns' => []];
        }
        foreach ($this->rows(
            'SELECT TABLE_NAME, COLUMN_NAME, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, GENERATION_EXPRESSION
             FROM information_schema.COLUMNS WHERE BINARY TABLE_SCHEMA = ? ORDER BY ORDINAL_POSITION',
            [$name]
        ) as $row) {
            if (isset($tables[$row['TABLE_NAME']])) {
                $tables[$row['TABLE_NAME']]['columns'][$row['COLUMN_NAME']] = $row;
            }
        }

        return $tables;
    }

    /** Read-only plan: report counts and column mappings without changing either schema. */
    public function plan(): array
    {
        $source = $this->schema($this->source);
        $target = $this->schema($this->target);
        foreach ([$source, $target] as $schema) {
            if (!isset($schema['users'], $schema['migrations'])) {
                throw new RuntimeException('Both databases must be accessible Atorit schemas (users and migrations required).');
            }
        }

        $plan = [];
        foreach ($target as $table => $definition) {
            $exists = isset($source[$table]);
            $action = match (true) {
                in_array($table, self::HISTORY, true) => 'preserve',
                in_array($table, self::TRANSIENT, true) => 'clear',
                !$exists => 'preserve',
                $table === 'options' => 'options',
                default => 'copy',
            };
            $columns = [];
            $notes = [];
            if (in_array($action, ['copy', 'options', 'clear'], true) && $definition['engine'] !== 'InnoDB') {
                throw new RuntimeException("Destination table {$table} must be InnoDB for rollback.");
            }
            if ($action === 'copy') {
                foreach ($definition['columns'] as $name => $column) {
                    if ($column['GENERATION_EXPRESSION'] !== '') {
                        continue;
                    }
                    if (isset($source[$table]['columns'][$name])) {
                        $columns[] = $name;
                    } elseif ($column['IS_NULLABLE'] === 'NO' && $column['COLUMN_DEFAULT'] === null
                        && !str_contains($column['EXTRA'], 'auto_increment')) {
                        throw new RuntimeException("Required destination column {$table}.{$name} has no source or default.");
                    } else {
                        $notes[] = "default: {$name}";
                    }
                }
                if (!$columns) {
                    throw new RuntimeException("No shared columns for {$table}.");
                }
                foreach (array_diff(array_keys($source[$table]['columns']), array_keys($definition['columns'])) as $name) {
                    $notes[] = "archive-only: {$name}";
                }
            }
            if ($action === 'options') {
                $placeholders = implode(', ', array_fill(0, count(self::OPTIONS), '?'));
                $optionKeys = $this->rows('SELECT ' . $this->id('key') . ' FROM ' . $this->table($this->source, $table)
                    . ' WHERE BINARY ' . $this->id('key') . " NOT IN ({$placeholders}) ORDER BY " . $this->id('key'), self::OPTIONS);
                $notes[] = count($optionKeys) . ' source keys kept in archive (environment/unreviewed)';
            }
            $plan[$table] = [
                'action' => $action,
                'source' => $exists ? $this->count($this->source, $table) : null,
                'target' => $this->count($this->target, $table),
                'columns' => $columns,
                'notes' => $notes,
            ];
        }
        foreach (array_diff_key($source, $target) as $table => $_) {
            $plan[$table] = [
                'action' => 'archive', 'source' => $this->count($this->source, $table),
                'target' => null, 'columns' => [], 'notes' => [],
            ];
        }

        return $plan;
    }

    private function expression(string $table, string $column): string
    {
        $field = 's.' . $this->id($column);

        return match ("{$table}.{$column}") {
            'users.socials', 'competition_logs.additional_data' =>
                "CASE WHEN JSON_VALID({$field}) = 0 AND TRIM({$field}) = '' THEN NULL ELSE {$field} END",
            'discount.user_id' => "NULLIF({$field}, 0)",
            'users.receive_sms' => "COALESCE(CAST({$field} AS UNSIGNED), 0)",
            'users.remember_token' => 'NULL',
            default => $field,
        };
    }

    private function copyOptions(): void
    {
        $source = $this->table($this->source, 'options');
        $target = $this->table($this->target, 'options');
        foreach (self::OPTIONS as $key) {
            $this->execute(
                "UPDATE {$target} d JOIN {$source} s ON BINARY d." . $this->id('key') . " = BINARY s." . $this->id('key')
                . " SET d.value = s.value, d.updated_at = s.updated_at WHERE BINARY s." . $this->id('key') . ' = ?',
                [$key]
            );
            $this->execute(
                "INSERT INTO {$target} (" . $this->id('key') . ", value, created_at, updated_at)
                 SELECT s." . $this->id('key') . ", s.value, s.created_at, s.updated_at FROM {$source} s
                 WHERE BINARY s." . $this->id('key') . " = ? AND NOT EXISTS
                 (SELECT 1 FROM {$target} d WHERE BINARY d." . $this->id('key') . " = BINARY s." . $this->id('key') . ')',
                [$key]
            );
        }
        // Historical discount activation/quota/ownership is not yet enforced in code.
        $this->execute("UPDATE {$target} SET value = '0' WHERE BINARY " . $this->id('key') . " = 'useCoupons'");
    }

    /** Check composite foreign keys as a whole; re-enabling MySQL checks is not retroactive. */
    private function validateForeignKeys(): void
    {
        $groups = [];
        foreach ($this->rows(
            'SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_SCHEMA,
                    REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE BINARY TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL
             ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION',
            [$this->target]
        ) as $key) {
            $groups[$key['TABLE_NAME']][$key['CONSTRAINT_NAME']][] = $key;
        }
        foreach ($groups as $table => $constraints) {
            foreach ($constraints as $name => $keys) {
                $this->stage = "{$table}.{$name}";
                $nonnull = [];
                $join = [];
                foreach ($keys as $key) {
                    $child = 'c.' . $this->id($key['COLUMN_NAME']);
                    $nonnull[] = "{$child} IS NOT NULL";
                    $join[] = 'p.' . $this->id($key['REFERENCED_COLUMN_NAME']) . " = {$child}";
                }
                $parent = $this->table($keys[0]['REFERENCED_TABLE_SCHEMA'], $keys[0]['REFERENCED_TABLE_NAME']);
                $child = $this->table($this->target, $table);
                $missing = (int) $this->scalar("SELECT COUNT(*) FROM {$child} c WHERE "
                    . implode(' AND ', $nonnull) . " AND NOT EXISTS (SELECT 1 FROM {$parent} p WHERE "
                    . implode(' AND ', $join) . ')');
                if ($missing !== 0) {
                    throw new RuntimeException("{$table}.{$name}: {$missing} orphan rows.");
                }
            }
        }
    }

    /** Exact per-ID monetary comparison, plus counts for every copied table. */
    private function validateMoney(array $plan): void
    {
        foreach (self::MONEY as $table => $fields) {
            if (($plan[$table]['action'] ?? '') !== 'copy') {
                continue;
            }
            $this->stage = "{$table} monetary validation";
            $source = $this->table($this->source, $table);
            $target = $this->table($this->target, $table);
            foreach (array_intersect($fields, $plan[$table]['columns']) as $field) {
                $column = $this->id($field);
                // The old frozen-assets amount is textual and may have a different collation.
                $equal = $table === 'frozen_assets'
                    ? "CAST(d.{$column} AS BINARY) <=> CAST(CONVERT(s.{$column} USING utf8mb4) AS BINARY)"
                    : "d.{$column} <=> s.{$column}";
                $missing = (int) $this->scalar("SELECT COUNT(*) FROM {$source} s
                    LEFT JOIN {$target} d ON d.id = s.id
                    WHERE d.id IS NULL OR NOT ({$equal})");
                if ($missing !== 0) {
                    throw new RuntimeException("{$table}.{$field}: {$missing} monetary values differ.");
                }
            }
        }
    }

    /**
     * All replacement DML is one transaction. Only session-level FK checks are
     * temporarily suspended to handle cycles; they are checked before commit.
     */
    public function apply(callable $progress): array
    {
        $plan = $this->plan();
        if ($this->pdo->inTransaction()) {
            throw new RuntimeException('Import needs its own database transaction.');
        }
        if ((int) $this->scalar('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE BINARY TRIGGER_SCHEMA = ?', [$this->target]) > 0) {
            throw new RuntimeException('Destination has triggers; review side effects before importing.');
        }
        $session = $this->rows('SELECT @@SESSION.foreign_key_checks AS fk, @@SESSION.sql_mode AS mode, @@SESSION.time_zone AS tz')[0];

        try {
            // Strict conversion errors must fail, not become silent truncation.
            // Retain zero IDs and legacy zero dates; UTC avoids timestamp timezone shifts.
            $this->pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION,NO_AUTO_VALUE_ON_ZERO'");
            $this->pdo->exec("SET SESSION time_zone = '+00:00'");
            $this->pdo->exec('SET SESSION foreign_key_checks = 0');
            $this->pdo->beginTransaction();

            foreach ($plan as $table => $item) {
                if (in_array($item['action'], ['copy', 'clear'], true)) {
                    $this->stage = "clear {$table}";
                    $this->pdo->exec('DELETE FROM ' . $this->table($this->target, $table));
                }
            }
            foreach ($plan as $table => $item) {
                $this->stage = "copy {$table}";
                if ($item['action'] === 'options') {
                    $this->copyOptions();
                    $progress($table, 'reviewed settings merged by key');
                } elseif ($item['action'] === 'copy') {
                    $target = $this->table($this->target, $table);
                    $source = $this->table($this->source, $table);
                    $columns = implode(', ', array_map(fn ($column) => $this->id($column), $item['columns']));
                    $expressions = implode(', ', array_map(fn ($column) => $this->expression($table, $column), $item['columns']));
                    $this->pdo->exec("INSERT INTO {$target} ({$columns}) SELECT {$expressions} FROM {$source} s");
                    $count = $this->count($this->target, $table);
                    if ($count !== $this->count($this->source, $table)) {
                        throw new RuntimeException("Row count mismatch: {$table}.");
                    }
                    $progress($table, "{$count} rows staged");
                } elseif ($item['action'] === 'clear') {
                    $progress($table, 'runtime records cleared');
                }
            }

            $this->validateForeignKeys();
            $this->validateMoney($plan);
            $this->stage = 'commit';
            $this->pdo->commit();

            return $plan;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            // Driver messages may contain email addresses, tokens or other private values.
            if ($exception instanceof \PDOException) {
                $code = $exception->errorInfo[1] ?? $exception->getCode();
                throw new RuntimeException("Import failed at {$this->stage} (MySQL error {$code}); row changes rolled back.");
            }
            throw $exception;
        } finally {
            $this->pdo->exec('SET SESSION foreign_key_checks = ' . (int) $session['fk']);
            $this->pdo->exec('SET SESSION sql_mode = ' . $this->pdo->quote($session['mode']));
            $this->pdo->exec('SET SESSION time_zone = ' . $this->pdo->quote($session['tz']));
        }
    }
}
