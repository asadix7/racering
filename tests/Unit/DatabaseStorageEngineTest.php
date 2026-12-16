<?php

namespace Tests\Unit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseStorageEngineTest extends TestCase
{
    public function test_mysql_config_uses_innodb(): void
    {
        $this->assertSame('InnoDB', config('database.connections.mysql.engine'));
    }

    public function test_mysql_schema_uses_innodb_even_when_server_session_defaults_to_myisam(): void
    {
        $tableName = 'test_storage_engine_' . bin2hex(random_bytes(6));
        $original = DB::selectOne('SELECT @@session.default_storage_engine AS engine')->engine;

        DB::statement("SET SESSION default_storage_engine = 'MyISAM'");

        try {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->string('uuid')->unique();
            });

            $table = DB::selectOne(
                'SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [$tableName]
            );

            $this->assertSame('InnoDB', $table->engine);
            $index = DB::selectOne(
                'SELECT NON_UNIQUE AS non_unique FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                [$tableName, 'uuid']
            );
            $this->assertNotNull($index);
            $this->assertSame(0, (int) $index->non_unique);
        } finally {
            try {
                Schema::dropIfExists($tableName);
            } finally {
                DB::statement('SET SESSION default_storage_engine = ?', [$original]);
            }
        }
    }
}
