<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Source MySQL 5.7 permits larger values than the original fresh schema.
        // Widen only; preserve nullability and collation, never convert JSON here.
        $columns = [
            'announcement' => ['description' => 'mediumText'],
            'blog_posts' => ['user_tags' => 'mediumText'],
            'chart_data' => ['value' => 'longText'],
            'clans' => ['clanPicture' => 'longText'],
            'events' => ['eventPicture' => 'longText'],
            'games' => ['gamePictures' => 'longText', 'rankingData' => 'longText'],
            'messages' => ['message' => 'longText'],
            'ticket_messages' => ['content' => 'longText'],
            'users' => ['joined_teams' => 'longText'],
            'visits' => ['list' => 'longText'],
        ];

        foreach ($columns as $name => $targets) {
            foreach (Schema::getColumns($name) as $column) {
                $field = $column['name'];
                $target = $targets[$field] ?? null;
                if ($target === null || !in_array($column['type_name'], ['text', 'mediumtext'], true)) {
                    continue;
                }
                if ($target === 'mediumText' && $column['type_name'] === 'mediumtext') {
                    continue;
                }

                Schema::table($name, function (Blueprint $table) use ($field, $target, $column) {
                    $definition = $target === 'longText'
                        ? $table->longText($field)
                        : $table->mediumText($field);
                    $definition->nullable($column['nullable']);
                    if ($column['collation'] !== null) {
                        $definition->charset(explode('_', $column['collation'])[0])
                            ->collation($column['collation']);
                    }
                    $definition->change();
                });
            }
        }
    }

    public function down(): void
    {
        // Forward-only: narrowing text can silently truncate imported content.
    }
};
