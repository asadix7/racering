<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseSessionPersistenceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_session_schema_supports_laravel_database_handler(): void
    {
        $this->assertTrue(Schema::hasColumns('sessions', [
            'id', 'user_id', 'ip_address', 'user_agent', 'payload', 'last_activity',
        ]));

        $id = Str::random(40);
        $first = new DatabaseSessionHandler(DB::connection(), 'sessions', 120);
        $this->assertTrue($first->write($id, 'synthetic-session-payload'));
        $this->assertDatabaseHas('sessions', ['id' => $id]);

        // A new handler can recover the session without relying on local files.
        $second = new DatabaseSessionHandler(DB::connection(), 'sessions', 120);
        $this->assertSame('synthetic-session-payload', $second->read($id));
        $this->assertTrue($second->destroy($id));
        $this->assertSame('', (new DatabaseSessionHandler(DB::connection(), 'sessions', 120))->read($id));
        $this->assertDatabaseMissing('sessions', ['id' => $id]);
    }

    public function test_expired_database_session_is_not_restored(): void
    {
        $id = Str::random(40);
        $handler = new DatabaseSessionHandler(DB::connection(), 'sessions', 120);
        $this->assertTrue($handler->write($id, 'expired-fixture'));
        DB::table('sessions')->where('id', $id)->update(['last_activity' => now()->subMinutes(121)->timestamp]);

        $this->assertSame('', (new DatabaseSessionHandler(DB::connection(), 'sessions', 120))->read($id));
    }
}
