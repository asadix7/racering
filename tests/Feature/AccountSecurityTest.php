<?php

namespace Tests\Feature;

use App\Enums\UserRestrictionType;
use App\Enums\UserTypes;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_accounts_receive_distinct_random_passwords(): void
    {
        if (!DB::table('countries')->where('id', 1)->exists()) {
            DB::table('countries')->insert(['id' => 1, 'name' => 'Fixture country', 'code' => 'IR', 'phonecode' => 98]);
        }

        $generated = [];
        Hash::partialMock()->shouldReceive('make')->twice()->withArgs(function ($password) use (&$generated) {
            $generated[] = $password;
            return strlen($password) === 64;
        })->andReturn('synthetic-password-hash');

        User::withoutEvents(function () {
            User::create_guest_user('09220000001');
            User::create_guest_user('09220000002');
        });

        $this->assertNotSame($generated[0], $generated[1]);
    }

    public function test_jwt_profile_only_contains_allowed_fields_and_blocking_revokes_access(): void
    {
        config(['jwt.secret' => str_repeat('unit-test-key', 4)]);
        $user = $this->user();
        $user->update(['code_melli' => '1234567890', 'cart_number' => '1234567890123456', 'wallet' => 130]);

        $result = $this->postJson('/api/login', [
            'username' => $user->username,
            'password' => 'synthetic-password',
        ])->assertOk();
        foreach (['code_melli', 'cart_number', 'wallet', 'password'] as $field) {
            $this->assertArrayNotHasKey($field, $result->json('user'));
        }

        $profile = $this->withToken($result->json('access_token'))->getJson('/api/user')
            ->assertOk()->assertJsonPath('id', $user->id);
        $this->assertArrayNotHasKey('wallet', $profile->json());

        $user->userRestrictions()->create(['restriction_type' => UserRestrictionType::FULL_BLOCK->value]);

        $this->getJson('/api/user')->assertForbidden();
        $blocked = $this->postJson('/api/login', [
            'username' => $user->username,
            'password' => 'synthetic-password',
        ])->assertForbidden();
        $this->assertArrayNotHasKey('access_token', $blocked->json());
    }

    public function test_missing_permission_denies_admin_route(): void
    {
        $this->actingAs($this->user(UserTypes::ADMIN));
        $this->post(route('admin.users.update', ['id' => 1]))
            ->assertRedirect(route('admin.home'))->assertSessionHasErrors('error');
    }

    public function test_identity_document_is_moved_and_only_served_to_authorized_users(): void
    {
        Storage::fake('public');
        Storage::fake('private');
        $owner = $this->user();
        $path = "identify/{$owner->id}/document.jpg";
        Storage::disk('public')->put($path, 'synthetic document');

        $identity = $owner->identity()->create(['key' => 'nationalCard', 'value' => ['original' => $path]]);

        $this->artisan('identity:privatize-documents')->assertExitCode(0);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('private')->assertExists($path);
        $this->artisan('identity:privatize-documents')->assertExitCode(0);

        $url = $identity->protectedMediaUrl();
        $this->get($url)->assertRedirect(route('login', ['redirect' => $url]));
        $this->actingAs($this->user())->get($url)->assertForbidden();
        $this->actingAs($owner)->get($url)->assertOk();
    }

    public function test_identity_document_not_yet_moved_is_still_served_to_authorized_users(): void
    {
        Storage::fake('public');
        Storage::fake('private');
        $owner = $this->user();
        $path = "identify/{$owner->id}/document.jpg";
        Storage::disk('public')->put($path, 'synthetic document');

        $url = $owner->identity()->create(['key' => 'nationalCard', 'value' => ['original' => $path]])->protectedMediaUrl();

        $this->actingAs($this->user())->get($url)->assertForbidden();
        $this->actingAs($owner)->get($url)->assertOk();
    }

    public function test_profile_wizard_marks_the_chosen_password_as_set(): void
    {
        $user = $this->user();
        $user->meta()->create(['key' => 'AllowChangePass', 'value' => true]);
        $user->meta()->create(['key' => 'profile_wizard_required', 'value' => true]);
        $this->actingAs($user);
        $this->assertTrue($user->allow_change_pass());

        $this->postJson(route('profile.wizard.username'), [
            'username' => 'wizard' . bin2hex(random_bytes(4)),
            'password' => 'wizard-password',
            'password_confirmation' => 'wizard-password',
        ])->assertOk();
        $this->postJson(route('profile.wizard.name'), ['first_name' => 'Test', 'last_name' => 'User'])->assertOk();
        User::withoutEvents(fn () => $this->postJson(route('profile.wizard.complete'), ['displayName' => 'Wizard user'])
            ->assertOk()->assertJsonPath('redirect', route('onboarding.games')));

        $this->assertTrue(Hash::check('wizard-password', $user->fresh()->password));
        $this->assertFalse($user->allow_change_pass());
    }

    public function test_skipping_the_profile_wizard_continues_to_onboarding(): void
    {
        $user = $this->user();
        $user->meta()->create(['key' => 'profile_wizard_required', 'value' => true]);

        $this->actingAs($user)->post(route('profile.wizard.skip'))->assertRedirect(route('onboarding.games'));
    }

    private function user(UserTypes $type = UserTypes::USER): User
    {
        return User::withoutEvents(fn () => User::create([
            'username' => 'account-test-' . bin2hex(random_bytes(5)),
            'displayName' => 'Test account',
            'type' => $type->value,
            'password' => Hash::make('synthetic-password'),
        ]));
    }
}
