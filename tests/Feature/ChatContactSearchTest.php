<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\Seeded;
use Tests\TestCase;

class ChatContactSearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_search_requires_authentication(): void
    {
        $this->getJson('/api/chat/search?q=test')->assertUnauthorized();
    }

    public function test_search_matches_username_and_display_name_without_self_or_type_zero(): void
    {
        DB::table('users')->where('id', Seeded::VERIFIED_ID)->update(['displayName' => 'مخاطب آزمایشی']);
        DB::table('users')->where('id', Seeded::GOD_ID)->update(['displayName' => 'مخاطب آزمایشی', 'type' => 0]);
        DB::table('users')->where('id', Seeded::MEMBER_ID)->update(['displayName' => 'مخاطب آزمایشی']);
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID));

        $this->getJson('/api/chat/search?q=' . urlencode('مخاطب'))
            ->assertOk()->assertJsonPath('ok', true)
            ->assertJsonCount(1, 'users')
            ->assertJsonPath('users.0.id', Seeded::VERIFIED_ID);

        $this->getJson('/api/chat/search?q=test_verified')
            ->assertOk()->assertJsonPath('users.0.id', Seeded::VERIFIED_ID);
        $this->getJson('/api/chat/search?q=zz-no-contact-match')
            ->assertOk()->assertJsonCount(0, 'users');
        $this->getJson('/api/chat/search?q=x')->assertUnprocessable();
    }

    public function test_empty_chat_list_and_self_chat_validation(): void
    {
        $this->actingAs(User::findOrFail(Seeded::ORGANIZER_ID));
        $this->getJson('/api/chat/list')->assertOk()->assertJsonPath('result', []);
        $this->getJson('/api/chat/list?chat_id=User_' . Seeded::ORGANIZER_ID)
            ->assertOk()->assertJsonPath('ok', false);
    }
}
