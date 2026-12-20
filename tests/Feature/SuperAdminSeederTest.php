<?php

namespace Tests\Feature;

use App\Enums\UserTypes;
use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use RuntimeException;
use Tests\Support\Seeded;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    use DatabaseTransactions;

    private function runSeeder(?string $phone): void
    {
        $previous = getenv('SUPER_ADMIN_PHONE');
        putenv($phone === null ? 'SUPER_ADMIN_PHONE' : 'SUPER_ADMIN_PHONE='.$phone);

        try {
            (new SuperAdminSeeder())->run();
        } finally {
            putenv($previous === false ? 'SUPER_ADMIN_PHONE' : 'SUPER_ADMIN_PHONE='.$previous);
        }
    }

    public function test_existing_verified_member_is_promoted_without_changing_credentials(): void
    {
        $user = User::findOrFail(Seeded::MEMBER_ID);
        $password = $user->getRawOriginal('password');
        $count = User::count();
        $phone = (string) $user->phone;

        $this->runSeeder($phone);
        $this->assertTrue($user->refresh()->isSuperAdmin());
        $this->assertSame($password, $user->getRawOriginal('password'));
        $this->assertSame($count, User::count());

        $updatedAt = $user->getRawOriginal('updated_at');
        $this->runSeeder($phone);
        $this->assertSame($updatedAt, $user->refresh()->getRawOriginal('updated_at'));
        $this->assertEquals(UserTypes::USER->value, User::findOrFail(Seeded::VERIFIED_ID)->type);
    }

    public function test_missing_input_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Set SUPER_ADMIN_PHONE');
        $this->runSeeder(null);
    }

    public function test_unknown_account_is_not_created(): void
    {
        $phone = '09999999999';
        $this->assertFalse(User::where('phone', $phone)->exists());
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Expected exactly one');
        $this->runSeeder($phone);
    }

    public function test_restricted_member_cannot_be_promoted(): void
    {
        $user = User::findOrFail(Seeded::RESTRICTED_ID);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Account must be verified');
        $this->runSeeder((string) $user->phone);
    }
}
