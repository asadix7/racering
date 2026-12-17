<?php

namespace Tests\Feature;

use App\Services\Database\LegacyDataImporter;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Tests\TestCase;

class LegacyDataImporterTest extends TestCase
{
    public function test_cross_schema_copy_is_atomic_and_keeps_migration_history(): void
    {
        $pdo = DB::connection()->getPdo();
        $suffix = bin2hex(random_bytes(5));
        $source = 'atorit_test_src_' . $suffix;
        $target = 'atorit_test_dst_' . $suffix;

        try {
            foreach ([$source, $target] as $schema) {
                $pdo->exec("CREATE DATABASE {$schema} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("CREATE TABLE {$schema}.migrations (id INT PRIMARY KEY) ENGINE=InnoDB");
                $pdo->exec("CREATE TABLE {$schema}.users (
                    id BIGINT UNSIGNED PRIMARY KEY, wallet BIGINT UNSIGNED NOT NULL,
                    socials " . ($schema === $source ? 'TEXT NOT NULL' : 'JSON NULL') . ",
                    receive_sms " . ($schema === $source ? 'BIT(1)' : 'TINYINT NOT NULL') . ",
                    remember_token VARCHAR(100) NULL
                ) ENGINE=InnoDB");
                $pdo->exec("CREATE TABLE {$schema}.orders (
                    id INT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, payed BIGINT UNSIGNED NOT NULL,
                    FOREIGN KEY (user_id) REFERENCES {$schema}.users(id)
                ) ENGINE=InnoDB");
                $pdo->exec("CREATE TABLE {$schema}.discount (
                    id INT PRIMARY KEY, user_id BIGINT UNSIGNED " . ($schema === $source ? 'NOT NULL' : 'NULL') . ",
                    value BIGINT NOT NULL
                ) ENGINE=InnoDB");
                $pdo->exec("CREATE TABLE {$schema}.options (
                    id INT AUTO_INCREMENT PRIMARY KEY, " . chr(96) . "key" . chr(96) . " VARCHAR(255) UNIQUE,
                    value TEXT, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
                ) ENGINE=InnoDB");
                $pdo->exec("CREATE TABLE {$schema}.sms_token (id INT PRIMARY KEY) ENGINE=InnoDB");
            }
            $pdo->exec("INSERT INTO {$source}.migrations VALUES (104)");
            $pdo->exec("INSERT INTO {$target}.migrations VALUES (128)");
            $pdo->exec("INSERT INTO {$source}.users VALUES (10, 500, '', 1, 'old-token')");
            $pdo->exec("INSERT INTO {$source}.orders VALUES (20, 10, 100)");
            $pdo->exec("INSERT INTO {$source}.discount VALUES (30, 0, 5)");
            $pdo->exec("INSERT INTO {$source}.sms_token VALUES (1)");
            $pdo->exec("INSERT INTO {$target}.sms_token VALUES (2)");
            $pdo->exec("INSERT INTO {$target}.users VALUES (99, 1, NULL, 0, NULL)");
            $key = chr(96) . 'key' . chr(96);
            $pdo->exec("INSERT INTO {$source}.options ({$key},value) VALUES ('appName','Legacy'),('gateway','production-secret')");
            $pdo->exec("INSERT INTO {$target}.options ({$key},value) VALUES ('appName','Test'),('gateway','sandbox'),('useCoupons','1')");

            $importer = new LegacyDataImporter($pdo, $source, $target);
            $this->assertSame(1, $importer->plan()['users']['source']);
            $this->assertEquals(99, $pdo->query("SELECT id FROM {$target}.users")->fetchColumn());

            $importer->apply(static function () {});
            $row = $pdo->query("SELECT * FROM {$target}.users")->fetch(PDO::FETCH_ASSOC);
            $this->assertEquals(10, $row['id']);
            $this->assertEquals(500, $row['wallet']);
            $this->assertNull($row['socials']);
            $this->assertNull($row['remember_token']);
            $this->assertEquals(1, $row['receive_sms']);
            $this->assertNull($pdo->query("SELECT user_id FROM {$target}.discount")->fetchColumn());
            $this->assertEquals(128, $pdo->query("SELECT id FROM {$target}.migrations")->fetchColumn());
            $this->assertEquals(104, $pdo->query("SELECT id FROM {$source}.migrations")->fetchColumn());
            $this->assertEquals(0, $pdo->query("SELECT COUNT(*) FROM {$target}.sms_token")->fetchColumn());
            $this->assertEquals(1, $pdo->query("SELECT COUNT(*) FROM {$source}.sms_token")->fetchColumn());
            $this->assertSame('sandbox', $pdo->query("SELECT value FROM {$target}.options WHERE {$key} = 'gateway'")->fetchColumn());
            $this->assertSame('Legacy', $pdo->query("SELECT value FROM {$target}.options WHERE {$key} = 'appName'")->fetchColumn());
            $this->assertSame('0', $pdo->query("SELECT value FROM {$target}.options WHERE {$key} = 'useCoupons'")->fetchColumn());

            $importer->apply(static function () {});
            $this->assertEquals(1, $pdo->query("SELECT COUNT(*) FROM {$target}.orders")->fetchColumn());

            // A non-empty invalid JSON value must fail, without losing the previous import.
            $pdo->exec("UPDATE {$source}.users SET socials = 'invalid', wallet = 999");
            try {
                $importer->apply(static function () {});
                $this->fail('Invalid JSON must abort the import.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('rolled back', $exception->getMessage());
            }
            $this->assertEquals(500, $pdo->query("SELECT wallet FROM {$target}.users")->fetchColumn());
            $this->assertEquals(1, $pdo->query("SELECT @@SESSION.foreign_key_checks")->fetchColumn());
        } finally {
            $pdo->exec("DROP DATABASE IF EXISTS {$target}");
            $pdo->exec("DROP DATABASE IF EXISTS {$source}");
        }
    }
}
