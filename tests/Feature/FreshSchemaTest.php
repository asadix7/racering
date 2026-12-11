<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Regression for KB-11 (fixed): a fresh migrate creates everything the code uses. */
#[Group('KB-11')]
#[Group('INF-02')]
class FreshSchemaTest extends TestCase
{
    public function test_a_fresh_migrate_creates_the_tables_and_columns_the_code_uses()
    {
        $this->assertTrue(Schema::hasTable('announcement'));
        $this->assertTrue(Schema::hasTable('fake_matches'));
        $this->assertTrue(Schema::hasColumns('chats', ['creator_id', 'receiver_id']));
        $this->assertTrue(Schema::hasColumn('orders', 'wallet_used'));
    }
}
