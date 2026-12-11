<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Tweet;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CommentReportMigrationTest extends TestCase
{
    private string $previousConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousConnection = DB::getDefaultConnection();

        config(['database.connections.comment_report_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]]);
        DB::setDefaultConnection('comment_report_test');

        require_once database_path('migrations/2025_05_24_175920_make_report_comment_morph_able.php');
        require_once database_path('migrations/2026_09_10_015035_add_morphable_to_comment_report_table.php');
        require_once database_path('migrations/2026_09_11_025746_make_comment_id_nullable_in_comment_report.php');
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->previousConnection);
        DB::purge('comment_report_test');

        parent::tearDown();
    }

    public function test_it_backfills_legacy_comment_reports_and_preserves_existing_associations()
    {

        Schema::create('comment_report', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('comment_id')->nullable();
        });
        DB::table('comment_report')->insert(['id' => 1, 'comment_id' => 17]);

        (new \MakeReportCommentMorphAble())->up();
        $backfill = new \AddMorphableToCommentReportTable();

        DB::table('comment_report')->insert([
            'id' => 2,
            'comment_id' => 19,
            'reportable_type' => Tweet::class,
            'reportable_id' => 42,
        ]);

        $backfill->up();
        $backfill->down();
        $backfill->up();

        $this->assertDatabaseHas('comment_report', [
            'id' => 1,
            'reportable_type' => Comment::class,
            'reportable_id' => 17,
        ]);
        $this->assertDatabaseHas('comment_report', [
            'id' => 2,
            'reportable_type' => Tweet::class,
            'reportable_id' => 42,
        ]);
    }

    public function test_fresh_migrations_support_reports_without_a_legacy_comment_id()
    {
        require_once database_path('migrations/2023_11_01_080927_create_comment_report.php');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
        });
        DB::table('users')->insert(['id' => 1]);

        (new \CreateCommentReport())->up();
        (new \MakeReportCommentMorphAble())->up();
        (new \AddMorphableToCommentReportTable())->up();
        (new \MakeCommentIdNullableInCommentReport())->up();

        $report = ['user_id' => 1, 'reportable_type' => Tweet::class, 'reportable_id' => 42];
        DB::table('comment_report')->insert($report);

        $this->assertDatabaseHas('comment_report', $report);
    }
}
