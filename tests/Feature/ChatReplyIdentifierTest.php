<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\Message;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\Seeded;
use Tests\TestCase;

class ChatReplyIdentifierTest extends TestCase
{
    use DatabaseTransactions;

    public function test_reply_preserves_the_complete_message_uuid(): void
    {
        $chat = Chat::findOrFail(Seeded::CHAT_UUID);
        $parent = new Message([
            'id' => 'a1234567-89ab-4cde-8f01-23456789abcd',
            'from_id' => Seeded::MEMBER_ID,
            'from_type' => 'User',
            'contentType' => 'text',
            'message' => ['text' => 'Original message'],
        ]);
        $chat->messages()->save($parent);
        $this->assertNull($parent->fresh()->reply_id);

        $reply = new Message([
            'from_id' => Seeded::VERIFIED_ID,
            'from_type' => 'User',
            'contentType' => 'text',
            'message' => ['text' => 'Reply'],
        ]);
        // Same assignment used by ChatController::sendMessage.
        $reply->reply_id = $parent->id;
        $chat->messages()->save($reply);

        $this->assertSame($parent->id, $reply->fresh()->reply_id);
        $this->assertTrue($chat->messages()->whereKey($reply->fresh()->reply_id)->exists());
    }
}
