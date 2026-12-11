<?php

namespace Tests\Feature;

use App\Services\OTPService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Characterization\Concerns\MoneyFixtures;
use Tests\TestCase;

/**
 * Regression for KB-01 (fixed): a gift of zero or a negative amount must move no money,
 * neither through the form nor through a confirmation whose session still carries such an amount.
 */
#[Group('KB-01')]
#[Group('PAY-09')]
#[Group('P0')]
class GiftTransferAmountTest extends TestCase
{
    use DatabaseTransactions;
    use MoneyFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMoney();
    }

    public static function badAmounts(): array
    {
        return ['negative' => [-500000], 'zero' => [0]];
    }

    #[DataProvider('badAmounts')]
    public function test_the_gift_form_refuses_the_amount(int $amount)
    {
        $sender = $this->verify($this->user('sender', 100000));
        $receiver = $this->verify($this->user('receiver'));

        $this->actingAs($sender)->post(route('dashboard.payments.checkAddGift'), [
            'requestAmount' => $amount, 'userInfo' => $receiver->username,
        ])->assertSessionHasErrors('requestAmount');

        $this->assertNull(session(OTPService::OTP_TOKEN_SESSION_NAME));
        $this->assertSame(100000, (int) $sender->fresh()->wallet);
    }

    #[DataProvider('badAmounts')]
    public function test_confirming_a_session_that_carries_the_amount_moves_nothing(int $amount)
    {
        $sender = $this->verify($this->user('sender', 100000));
        $receiver = $this->verify($this->user('receiver'));
        $this->actingAs($sender)->post(route('dashboard.payments.checkAddGift'), [
            'requestAmount' => 1000, 'userInfo' => $receiver->username,
        ])->assertSessionHasNoErrors();

        $otp = session(OTPService::OTP_TOKEN_SESSION_NAME);
        $otp['withdraw_value'] = $amount;
        $this->withSession([OTPService::OTP_TOKEN_SESSION_NAME => $otp]);

        $this->confirmOtp($sender)->assertSessionHasErrors('message');

        $this->assertSame(100000, (int) $sender->fresh()->wallet);
        $this->assertSame(0, (int) $receiver->fresh()->getGiftWallet());
    }
}
