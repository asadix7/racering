<?php

namespace Tests\Feature;

use App\Enums\UserTypes;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NationalCodeUniquenessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_a_national_code_cannot_be_used_by_a_second_account(): void
    {
        $this->user('0012345678');
        $second = $this->user();

        foreach (['0012345678', '۰۰۱۲۳۴۵۶۷۸', '٠٠١٢٣٤٥٦٧٨'] as $code) {
            $this->submit($second, $code)->assertSessionHasErrors('code_melli');
            $this->assertSame('', $second->fresh()->code_melli);
        }
    }

    public function test_a_code_stored_with_persian_digits_or_on_a_deleted_account_is_still_taken(): void
    {
        $this->user('۰۰۱۲۳۴۵۶۷۸');
        $this->user('0087654321')->delete();
        $second = $this->user();

        $this->submit($second, '0012345678')->assertSessionHasErrors('code_melli');
        $this->submit($second, '0087654321')->assertSessionHasErrors('code_melli');
    }

    public function test_own_and_unused_codes_are_accepted_and_saved_with_latin_digits(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->submit($user, '۰۰۱۲۳۴۵۶۷۸')->assertSessionHasNoErrors();
        $this->assertSame('0012345678', $user->fresh()->code_melli);

        // sending the documents again with the same code
        $this->submit($user->fresh(), '0012345678')->assertSessionHasNoErrors();
    }

    private function submit(User $user, string $code)
    {
        $this->flushSession();

        return $this->actingAs($user)->post(route('dashboard.settings.identify'), [
            'first_name' => 'علی',
            'last_name'  => 'رضایی',
            'code_melli' => $code,
        ]);
    }

    private function user(string $code = ''): User
    {
        return User::withoutEvents(function () use ($code) {
            $user = User::create([
                'username'    => 'melli-test-' . bin2hex(random_bytes(5)),
                'displayName' => 'Test account',
                'type'        => UserTypes::USER->value,
                'password'    => Hash::make('synthetic-password'),
            ]);
            $user->forceFill([
                'code_melli'        => $code,
                'phone'             => '092' . random_int(10000000, 99999999),
                'phone_verified_at' => now(),
            ])->save();

            return $user;
        });
    }
}
