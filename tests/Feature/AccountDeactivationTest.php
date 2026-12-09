<?php

namespace Tests\Feature;

use App\Enums\UserRestrictionType;
use App\Enums\UserTypes;
use App\Models\Options;
use App\Models\User;
use App\Services\OTPService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountDeactivationTest extends TestCase
{
    use DatabaseTransactions;

    private const PHONE = '09220000117';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        if (!DB::table('countries')->where('id', 1)->exists()) {
            DB::table('countries')->insert(['id' => 1, 'name' => 'Fixture country', 'code' => 'IR', 'phonecode' => 98]);
        }
        Options::updateOrCreate(['key' => 'OTPtype'], ['value' => OTPService::SEND_OTP]);
    }

    public function test_deactivating_logs_the_user_out(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->post(route('dashboard.settings.deactivateAccount'), ['deactivateAccount' => 1])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertGuest();
        $this->assertEquals(1, $user->fresh()->inactive);
    }

    public function test_deleting_logs_the_user_out(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->post(route('dashboard.settings.deactivateAccount'), ['deactivateAccount' => 0])
            ->assertRedirect();

        $this->assertGuest();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_password_login_reactivates_a_deactivated_account(): void
    {
        $user = $this->user();
        $this->actingAs($user)->post(route('dashboard.settings.deactivateAccount'), ['deactivateAccount' => 1]);
        $this->assertGuest();

        $this->post(route('login'), ['username' => self::PHONE])->assertRedirect();
        $this->post(route('login.confirm.submit'), ['confirmWith' => 'password', 'password' => 'synthetic-password'])
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertEquals(0, $user->fresh()->inactive);
    }

    public function test_registering_again_after_deactivation_creates_a_new_account(): void
    {
        $this->assertRegistrationCreatesNewAccount(function (User $user) {
            $user->forceFill(['inactive' => 1])->saveQuietly();
        });
    }

    public function test_registering_again_after_deletion_creates_a_new_account(): void
    {
        $this->assertRegistrationCreatesNewAccount(fn (User $user) => $user->delete());
    }

    public function test_registering_with_an_active_account_signs_into_it(): void
    {
        $user = $this->user();

        $this->confirmRegistrationCode();

        $this->assertAuthenticatedAs($user);
        $this->assertSame(self::PHONE, $user->fresh()->phone);
    }

    public function test_a_restricted_account_cannot_be_replaced_by_registering_again(): void
    {
        $user = $this->user();
        $user->userRestrictions()->create(['restriction_type' => UserRestrictionType::FULL_BLOCK->value, 'is_active' => true]);
        $user->forceFill(['inactive' => 1])->saveQuietly();

        $this->confirmRegistrationCode();

        $this->assertSame(self::PHONE, $user->fresh()->phone);
        $this->assertSame(1, User::withTrashed()->where('phone', self::PHONE)->count());
    }

    public function test_forgot_password_keeps_the_deactivated_account(): void
    {
        $user = $this->user();
        $user->forceFill(['inactive' => 1])->saveQuietly();

        $this->confirmRegistrationCode('forget')->assertRedirectContains('id=' . $user->id);

        $this->assertSame(self::PHONE, $user->fresh()->phone);
    }

    public function test_a_deleted_restricted_account_is_not_signed_into_or_replaced(): void
    {
        $user = $this->user();
        $user->userRestrictions()->create(['restriction_type' => UserRestrictionType::FULL_BLOCK->value, 'is_active' => true]);
        $user->delete();

        $this->confirmRegistrationCode()->assertRedirect(route('login'))->assertSessionHas('error');

        $this->assertGuest();
        $this->assertSame(1, User::withTrashed()->where('phone', self::PHONE)->count());
    }

    public function test_login_page_shows_the_deactivation_message(): void
    {
        $user = $this->user();
        $response = $this->actingAs($user)
            ->post(route('dashboard.settings.deactivateAccount'), ['deactivateAccount' => 1]);

        $this->get($response->headers->get('Location'))->assertOk()->assertSee('حساب شما غیرفعال شد');
    }

    private function assertRegistrationCreatesNewAccount(callable $close): void
    {
        $old = $this->user();
        $close($old);

        $this->confirmRegistrationCode()->assertRedirect();

        $new = User::firstWhere('phone', self::PHONE);
        $this->assertNotNull($new);
        $this->assertNotSame($old->id, $new->id);
        $this->assertAuthenticatedAs($new);

        $old = User::withTrashed()->find($old->id);
        $this->assertNull($old->phone);
        $this->assertSame(self::PHONE, $old->meta()->firstWhere('key', 'released_phone')->value);
    }

    private function confirmRegistrationCode(string $requestFor = 'register')
    {
        return $this->withSession([OTPService::OTP_TOKEN_SESSION_NAME => [
            'user_phone' => self::PHONE,
            'token'      => '1234',
        ]])->post(route('register.confirm.token'), ['otp' => ['1', '2', '3', '4'], 'request_for' => $requestFor]);
    }

    private function user(): User
    {
        return User::withoutEvents(fn () => User::create([
            'username'    => 'deactivation-test-' . bin2hex(random_bytes(5)),
            'displayName' => 'Test account',
            'phone'       => self::PHONE,
            'type'        => UserTypes::USER->value,
            'password'    => Hash::make('synthetic-password'),
        ]));
    }
}
