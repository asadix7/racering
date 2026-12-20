<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_memberships', function (Blueprint $table): void {
            $table->boolean('may_publish')->default(false);
        });
        Schema::create('team_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->text('body');
            $table->timestamp('removed_at')->nullable();
            $table->foreignId('removed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['team_id', 'removed_at', 'id'], 'team_posts_feed_index');
        });
    }

    public function down(): void
    {
        if (DB::table('team_posts')->exists() || DB::table('team_memberships')->where('may_publish', true)->exists()) {
            throw new \RuntimeException('Cannot discard team content or publication grants.');
        }
        Schema::dropIfExists('team_posts');
        Schema::table('team_memberships', fn (Blueprint $table) => $table->dropColumn('may_publish'));
    }
};
