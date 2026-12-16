<?php

namespace Tests\Unit;

use Illuminate\Support\Env;
use PHPUnit\Framework\TestCase;

class DatabaseSslConfigTest extends TestCase
{
    public function test_mysql_ssl_ca_option_is_compatible_with_supported_php_versions(): void
    {
        if (!extension_loaded('pdo_mysql')) {
            self::markTestSkipped('pdo_mysql is not installed.');
        }

        $repository = Env::getRepository();
        $previous = $repository->get('MYSQL_ATTR_SSL_CA');
        $repository->clear('MYSQL_ATTR_SSL_CA');
        $repository->set('MYSQL_ATTR_SSL_CA', '/test/mysql-ca.pem');

        // Load the actual config, turning any PHP deprecation into a failure.
        set_error_handler(static function (int $severity, string $message): bool {
            throw new \ErrorException($message, 0, $severity);
        }, E_DEPRECATED | E_USER_DEPRECATED);

        try {
            $config = require dirname(__DIR__, 2).'/config/database.php';
            $key = defined('Pdo\\Mysql::ATTR_SSL_CA')
                ? \Pdo\Mysql::ATTR_SSL_CA
                : \PDO::MYSQL_ATTR_SSL_CA;

            self::assertSame('/test/mysql-ca.pem', $config['connections']['mysql']['options'][$key]);

            $repository->clear('MYSQL_ATTR_SSL_CA');
            $config = require dirname(__DIR__, 2).'/config/database.php';
            self::assertArrayNotHasKey($key, $config['connections']['mysql']['options']);
        } finally {
            restore_error_handler();
            $repository->clear('MYSQL_ATTR_SSL_CA');

            if ($previous !== null) {
                $repository->set('MYSQL_ATTR_SSL_CA', $previous);
            }
        }
    }
}
