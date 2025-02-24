<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChatSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $chats = [
            ['id' => 'default-chat-1'],
            ['id' => 'default-chat-2'],
        ];
        DB::table('chats')->insert($chats);

        $chatables = [
            ['chat_id' => 'default-chat-1', 'chatable_type' => 'User', 'chatable_id' => 1],
            ['chat_id' => 'default-chat-1', 'chatable_type' => 'User', 'chatable_id' => 2],
            ['chat_id' => 'default-chat-2', 'chatable_type' => 'User', 'chatable_id' => 3],
            ['chat_id' => 'default-chat-2', 'chatable_type' => 'User', 'chatable_id' => 1],
        ];
        DB::table('chatables')->insert($chatables);

        $messages = [
            ['id' => 'default-message-1', 'chat_id' => 'default-chat-1', 'from_id' => 1, 'from_type' => 'User', 'contentType' => 'text', 'message' => json_encode(['text' => 'اولین پیام']), 'created_at' => date('Y-m-d H:i:s', (time() - 2592000))],
            ['id' => 'default-message-2', 'chat_id' => 'default-chat-1', 'from_id' => 2, 'from_type' => 'User', 'contentType' => 'text', 'message' => json_encode(['text' => 'دومین پیام']), 'created_at' => date('Y-m-d H:i:s', (time() - 2592000))],
            ['id' => 'default-message-3', 'chat_id' => 'default-chat-1', 'from_id' => 2, 'from_type' => 'User', 'contentType' => 'text', 'message' => json_encode(['text' => 'سومین پیام']), 'created_at' => date('Y-m-d H:i:s', (time() - 2592000))],
            ['id' => 'default-message-4', 'chat_id' => 'default-chat-1', 'from_id' => 1, 'from_type' => 'User', 'contentType' => 'text', 'message' => json_encode(['text' => 'چهارمین پیام']), 'created_at' => date('Y-m-d H:i:s', (time() - 2592000))],
            ['id' => 'default-message-5', 'chat_id' => 'default-chat-2', 'from_id' => 3, 'from_type' => 'User', 'contentType' => 'text', 'message' => json_encode(['text' => 'اولین پیام چت 2']), 'created_at' => date('Y-m-d H:i:s', (time() - 2592000))],
        ];
        DB::table('messages')->insert($messages);
    }
}
