<?php

namespace Database\Seeders;

use App\Enums\UserTypes;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    /**
     * Explicit operator-only promotion; never include in DatabaseSeeder.
     * Supply SUPER_ADMIN_PHONE in the process environment.
     */
    public function run(): void
    {
        $phone = getenv('SUPER_ADMIN_PHONE');

        if (!is_string($phone) || !preg_match('/\A09[0-9]{9}\z/', $phone)) {
            throw new RuntimeException('Set SUPER_ADMIN_PHONE to an existing Iranian mobile number.');
        }

        DB::transaction(function () use ($phone): void {
            $users = User::query()->where('phone', $phone)->lockForUpdate()->limit(2)->get();

            if ($users->count() !== 1) {
                throw new RuntimeException('Expected exactly one existing active account.');
            }

            $user = $users->firstOrFail();

            if (!$user->phone_verified_at || $user->inactive || $user->isFullyBlocked()) {
                throw new RuntimeException('Account must be verified, active and unrestricted from login.');
            }

            if (!$user->isSuperAdmin()) {
                $user->forceFill(['type' => UserTypes::GOD->value])->saveOrFail();
            }
        });

        $this->command?->info('Existing account has super admin access.');
    }
}
