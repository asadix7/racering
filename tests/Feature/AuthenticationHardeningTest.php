<?php

namespace Tests\Feature;

use App\Enums\UserRestrictionType;
use App\Models\User;
use App\Services\OTPService;
use App\Support\LocalRedirect;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationHardeningTest extends TestCase
{
    use DatabaseTransactions;

    public function test_operations_are_not_registered_as_web_routes(): void
    {
        $paths = collect(Route::getRoutes()->getRoutes())->pluck('uri');

        foreach (['ca', 'sync-route', 'test-email', 'run-schedule', 'mm', 'crq/{any?}', 'test'] as $path) {
            $this->assertNotContains($path, $paths);
        }
    }

    public function test_registration_verifies_session_once_and_returns_a_jwt(): void
    {
        config(['jwt.secret' => str_repeat('synthetic-jwt-secret', 4)]);

        if (!DB::table('countries')->where('id', 1)->exists()) {
            DB::table('countries')->insert(['id' => 1, 'name' => 'Fixture country', 'code' => 'IR', 'phonecode' => 98]);
        }

        $email = 'otp-test@example.test';
        $payload = ['otp' => [1, 2, 3, 4]];

        User::withoutEvents(function () use ($email, $payload) {
            $response = $this->withSession([OTPService::OTP_TOKEN_SESSION_NAME => [
                'user_phone' => $email,
                'token' => 1234,
                'create_for' => OTPService::request_for_register,
                'exp_time' => now()->addMinute(),
            ]])->postJson('/api/register/verify', $payload)->assertOk()
                ->assertJsonPath('user.email', $email);

            $this->postJson('/api/register/verify', $payload)->assertStatus(400);
            $this->withToken($response->json('token'))->getJson('/api/user')
                ->assertOk()->assertJsonPath('email', $email);
        });
    }

    public function test_otp_verification_has_a_rate_limit(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/register/verify')->assertStatus(400);
        }

        $this->postJson('/api/register/verify')->assertStatus(429);
    }

    public function test_inactive_restrictions_do_not_block_the_account(): void
    {
        $user = User::withoutEvents(fn () => User::create(['username' => 'inactive-restriction-test', 'type' => 2, 'password' => 'synthetic-hash']));
        $user->userRestrictions()->create([
            'restriction_type' => UserRestrictionType::FULL_BLOCK->value,
            'is_active' => false,
        ]);

        $this->assertFalse($user->isFullyBlocked());
    }

    public function test_redirect_only_accepts_local_destinations(): void
    {
        $request = Request::create('https://atorit.example/login');

        $this->assertSame('/dashboard?tab=profile', LocalRedirect::target($request, '/dashboard?tab=profile'));
        $this->assertSame('/dashboard', LocalRedirect::target($request, 'https://atorit.example/dashboard'));
        $this->assertNull(LocalRedirect::target($request, 'https://outside.example/dashboard'));
        $this->assertNull(LocalRedirect::target($request, '//outside.example/dashboard'));
        $this->assertNull(LocalRedirect::target($request, 'https://atorit.example:9000/dashboard'));
    }
}
