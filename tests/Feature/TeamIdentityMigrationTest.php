<?php

namespace Tests\Feature;

use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Support\Seeded;
use Tests\TestCase;

// MySQL DDL is not transactional. Always restore the empty schema in finally.
class TeamIdentityMigrationTest extends TestCase
{
    public function test_empty_schema_rolls_back_and_reapplies_without_touching_legacy_clans(): void
    {
        $migration = require database_path('migrations/2026_12_17_000002_create_teams_table.php');
        $this->assertFalse(DB::table('teams')->exists());
        $clans = DB::table('clans')->count();
        $memberships = require database_path('migrations/2026_12_19_000004_add_team_creation_and_memberships.php');

        $captains = require database_path('migrations/2026_12_19_000005_add_team_captains.php');

        $workflow = require database_path('migrations/2026_12_19_000006_add_team_membership_workflow.php');

        $offers = require database_path('migrations/2026_12_19_000007_create_team_creation_offers.php');

        $conditions = require database_path('migrations/2026_12_19_000008_add_membership_conditions_and_history.php');

        $expiry = require database_path('migrations/2026_12_20_000009_add_team_expiry_indexes.php');

        $roster = require database_path('migrations/2026_12_20_000010_create_team_roster_locks.php');

        $transfers = require database_path('migrations/2026_12_20_000011_create_team_membership_transfers.php');

        $consent = require database_path('migrations/2026_12_20_000012_add_transfer_consent.php');

        $ownership = require database_path('migrations/2026_12_20_000013_create_team_ownership_transfers.php');

        $lifecycle = require database_path('migrations/2026_12_20_000014_add_team_lifecycle.php');

        $content = require database_path('migrations/2026_12_20_235900_create_team_posts_and_publication_grants.php');

        $usernames = require database_path('migrations/2026_12_24_110000_add_team_usernames.php');

        $wallet = require database_path('migrations/2026_12_25_210000_create_team_wallet_ledger.php');

        $periods = require database_path('migrations/2026_12_26_000001_create_team_membership_periods.php');

        $origin = require database_path('migrations/2026_12_26_000002_add_team_competition_payment_origin.php');
        $settlement = require database_path('migrations/2026_12_26_000003_create_team_competition_settlements.php');
        $awards = require database_path('migrations/2026_12_26_000004_create_team_competition_award_funds.php');
        $awardRefund = require database_path('migrations/2026_12_26_000005_add_team_award_refund_reference.php');
        $gateway = require database_path('migrations/2026_12_26_000006_create_team_competition_gateway_intents.php');
        $revenue = require database_path('migrations/2026_12_26_000007_add_team_competition_revenue_distribution.php');

        $sporting = require database_path('migrations/2026_12_26_000008_create_team_sporting_history.php');

        try {
            $sporting->down();
            $revenue->down();
            $gateway->down();
            $awardRefund->down();
            $awards->down();
            $settlement->down();
            $origin->down();
            $periods->down();
            $this->assertFalse(Schema::hasTable('team_membership_periods'));
            $wallet->down();
            $this->assertFalse(Schema::hasTable('team_wallet_entries'));
            $this->assertFalse(Schema::hasTable('team_wallet_reservations'));
            $this->assertFalse(Schema::hasTable('team_wallets'));
            $usernames->down();
            $this->assertFalse(Schema::hasTable('team_usernames'));
            $this->assertFalse(Schema::hasColumn('teams', 'username'));
            $content->down();
            $this->assertFalse(Schema::hasTable('team_posts'));
            $this->assertFalse(Schema::hasColumn('team_memberships', 'may_publish'));
            $lifecycle->down();
            $this->assertTrue(Schema::hasIndex('teams', 'teams_game_id_foreign'));
            $this->assertFalse(Schema::hasColumn('teams', 'lifecycle_status'));
            $ownership->down();
            $consent->down();
            $transfers->down();
            $roster->down();
            $expiry->down();
            $conditions->down();
            $offers->down();
            $workflow->down();
            $captains->down();
            $memberships->down();
            $migration->down();
            $this->assertFalse(Schema::hasTable('teams'));
            $this->assertTrue(Schema::hasTable('clans'));
            $migration->up();
            $memberships->up();
            $captains->up();
            $workflow->up();
            $offers->up();
            $conditions->up();
            $expiry->up();
            $roster->up();
            $transfers->up();
            $consent->up();
            $ownership->up();
            $lifecycle->up();
            $content->up();
            $usernames->up();
            $wallet->up();
            $periods->up();
            $origin->up();
            $settlement->up();
            $awards->up();
            $awardRefund->up();
            $gateway->up();
            $revenue->up();
            $sporting->up();
            $this->assertTrue(Schema::hasTable('team_membership_periods'));
            $this->assertTrue(Schema::hasTable('team_wallet_entries'));
            $this->assertTrue(Schema::hasTable('team_posts'));
            $this->assertTrue(Schema::hasTable('team_usernames'));
            $this->assertTrue(Schema::hasColumn('teams', 'username'));
            $this->assertTrue(Schema::hasColumn('team_memberships', 'may_publish'));
            $this->assertTrue(Schema::hasIndex('teams', 'teams_game_lifecycle_index'));
            $this->assertFalse(Schema::hasIndex('teams', 'teams_game_id_foreign'));
            $this->assertTrue(Schema::hasColumns('teams', ['id', 'public_id', 'game_id', 'owner_id', 'creator_id']));
            $this->assertTrue(Schema::hasTable('team_memberships'));
            $this->assertSame($clans, DB::table('clans')->count());
        } finally {
            if (!Schema::hasTable('teams')) {
                $migration->up();
            }
            if (!Schema::hasTable('team_memberships')) {
                $memberships->up();
            }
            if (!Schema::hasTable('team_captain_revisions')) {
                $captains->up();
            }
            if (!Schema::hasTable('team_membership_events')) {
                $workflow->up();
            }
            if (!Schema::hasTable('team_creation_offers')) {
                $offers->up();
            }
            if (!Schema::hasColumn('games', 'team_membership_conditions')) {
                $conditions->up();
            }
            if (!Schema::hasTable('team_roster_locks')) {
                $roster->up();
            }
            if (!Schema::hasTable('team_membership_transfers')) {
                $transfers->up();
            }
            if (!Schema::hasColumn('team_membership_transfers', 'request_id')) {
                $consent->up();
            }
            if (!Schema::hasTable('team_ownership_transfers')) {
                $ownership->up();
            }
            if (!Schema::hasTable('team_lifecycle_revisions')) {
                $lifecycle->up();
            }
            if (!Schema::hasColumn('team_memberships', 'may_publish') && !Schema::hasTable('team_posts')) {
                $content->up();
            }
            if (!Schema::hasTable('team_usernames') || !Schema::hasColumn('teams', 'username')) {
                $usernames->up();
            }
            if (!Schema::hasTable('team_wallets')) {
                $wallet->up();
            }
            if (!Schema::hasTable('team_membership_periods')) {
                $periods->up();
            }
            if (!Schema::hasColumn('team_competition_payments', 'source_kind')) {
                $origin->up();
            }
            if (!Schema::hasTable('team_competition_settlements')) {
                $settlement->up();
            }
            if (!Schema::hasTable('team_competition_award_funds')) {
                $awards->up();
            }
            if (!Schema::hasColumn('team_competition_award_funds', 'refund_id')) {
                $awardRefund->up();
            }
            if (!Schema::hasTable('team_competition_gateway_intents')) {
                $gateway->up();
            }
            if (!Schema::hasColumn('team_competition_settlements', 'platform_bps')) {
                $revenue->up();
            }
            if (!Schema::hasTable('team_sporting_results')) {
                $sporting->up();
            }
            foreach (['team_membership_requests', 'team_creation_offers'] as $table) {
                if (!Schema::hasIndex($table, 'team_expiry_scan_index')) {
                    Schema::table($table, function (\Illuminate\Database\Schema\Blueprint $blueprint) {
                        $blueprint->index(['status', 'expires_at', 'id'], 'team_expiry_scan_index');
                    });
                }
            }
        }
    }

    public function test_rollback_refuses_to_delete_team_records(): void
    {
        $migration = require database_path('migrations/2026_12_17_000002_create_teams_table.php');
        $team = Team::factory()->create(['game_id' => Seeded::GAME_ID, 'owner_id' => Seeded::MEMBER_ID]);

        try {
            try {
                $migration->down();
                $this->fail('Rollback must preserve existing teams.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('Cannot roll back teams', $exception->getMessage());
            }
            $this->assertDatabaseHas('teams', ['id' => $team->id]);
        } finally {
            if (Schema::hasTable('teams')) {
                DB::table('teams')->where('id', $team->id)->delete();
            } else {
                $migration->up();
            }
        }
    }

    public function test_username_migration_backfills_legacy_teams_and_rollback_refuses_to_drop_data(): void
    {
        $migration = require database_path('migrations/2026_12_24_110000_add_team_usernames.php');
        $this->assertFalse(DB::table('teams')->exists());
        $migration->down();

        $id = DB::table('teams')->insertGetId([
            'public_id' => (string) \Illuminate\Support\Str::ulid(),
            'game_id' => Seeded::GAME_ID,
            'owner_id' => Seeded::MEMBER_ID,
            'creator_id' => Seeded::MEMBER_ID,
            'name' => 'Legacy team without username',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $migration->up();
            $team = DB::table('teams')->where('id', $id)->first(['username']);
            $this->assertNotNull($team->username);
            $this->assertMatchesRegularExpression('/\Ateam-[a-z0-9]{8}\z/', $team->username);
            $this->assertDatabaseHas('team_usernames', ['team_id' => $id, 'username' => $team->username]);

            try {
                $migration->down();
                $this->fail('Rollback must preserve usernames.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('Cannot roll back team usernames', $exception->getMessage());
            }
            $this->assertTrue(Schema::hasColumn('teams', 'username'));
            $this->assertTrue(Schema::hasTable('team_usernames'));
        } finally {
            DB::table('teams')->where('id', $id)->delete();
            if (!Schema::hasTable('team_usernames') || !Schema::hasColumn('teams', 'username')) {
                $migration->up();
            }
        }
    }
}
