<?php

namespace Tests\Surface;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\Snapshot;
use Tests\TestCase;

/**
 * Schema built by the migrations, compared with tests/__snapshots__/schema.json.
 * Needs a freshly migrated database (migrate:fresh).
 */
#[Group('INF-02')]
class SchemaSnapshotTest extends TestCase
{
    use Snapshot;

    public function test_database_schema_matches_the_snapshot(): void
    {
        $tables = [];

        foreach ($this->rows('TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLLATION_NAME', 'COLUMNS', 'TABLE_NAME, COLUMN_NAME') as $c) {
            $tables[$c->TABLE_NAME]['columns'][$c->COLUMN_NAME] = [
                'type'      => $c->COLUMN_TYPE,
                'nullable'  => $c->IS_NULLABLE === 'YES',
                'default'   => $c->COLUMN_DEFAULT,
                'extra'     => $c->EXTRA,
                'collation' => $c->COLLATION_NAME,
            ];
        }

        foreach ($this->rows('TABLE_NAME, INDEX_NAME, NON_UNIQUE, COLUMN_NAME', 'STATISTICS', 'TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX') as $i) {
            $tables[$i->TABLE_NAME]['indexes'][$i->INDEX_NAME]['unique'] = !$i->NON_UNIQUE;
            $tables[$i->TABLE_NAME]['indexes'][$i->INDEX_NAME]['columns'][] = $i->COLUMN_NAME;
        }

        $keys = DB::select(
            'SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, r.DELETE_RULE, r.UPDATE_RULE
             FROM information_schema.KEY_COLUMN_USAGE k
             JOIN information_schema.REFERENTIAL_CONSTRAINTS r
               ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND r.TABLE_NAME = k.TABLE_NAME
             WHERE k.TABLE_SCHEMA = DATABASE()
             ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION'
        );
        foreach ($keys as $k) {
            $tables[$k->TABLE_NAME]['foreign_keys'][$k->CONSTRAINT_NAME][] = [
                'column'     => $k->COLUMN_NAME,
                'references' => "{$k->REFERENCED_TABLE_NAME}.{$k->REFERENCED_COLUMN_NAME}",
                'on_delete'  => $k->DELETE_RULE,
                'on_update'  => $k->UPDATE_RULE,
            ];
        }

        $this->assertNotEmpty($tables);
        $this->assertMatchesSnapshot('schema', $tables, ['INF-02']);
    }

    private function rows(string $select, string $view, string $order): array
    {
        return DB::select("SELECT {$select} FROM information_schema.{$view} WHERE TABLE_SCHEMA = DATABASE() ORDER BY {$order}");
    }
}
