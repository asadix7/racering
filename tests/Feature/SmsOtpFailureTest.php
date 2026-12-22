<?php

namespace Tests\Feature;

use App\Exceptions\OTPErrors;
use App\Models\SmsToken;
use App\Services\OTPService;
use App\Services\SMSService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class SmsOtpFailureTest extends TestCase
{
    use DatabaseTransactions;

    private function otp(SMSService $sms, int $mode = OTPService::SEND_OTP): OTPService
    {
        return (new OTPService(new SmsToken(), $sms))
            ->setDeviceType(OTPService::device_type_phone)
            ->setReceiverAddress('09999999998')
            ->setToken(1234)
            ->set_for(OTPService::request_for_register)
            ->set_otp_type($mode);
    }

    public function test_send_does_not_depend_on_balance(): void
    {
        config(['app.IPPanel_sms_key' => 'fake-test-key']);
        $sms = Mockery::mock(SMSService::class);
        $sms->shouldReceive('setSMSInstance')->once()->with('fake-test-key')->andReturnSelf();
        $sms->shouldNotReceive('get_balance');
        $sms->shouldReceive('send_code_with_pattern')->once()->with(1234, '09999999998')->andReturn(123);

        $this->assertTrue($this->otp($sms)->handel_OTP());
        $this->assertSame(1234, Session::get(OTPService::OTP_TOKEN_SESSION_NAME.'.token'));
    }

    public function test_provider_failure_clears_session_and_preserves_attempt_counter(): void
    {
        config(['app.IPPanel_sms_key' => 'fake-test-key']);
        Log::spy();
        $sms = Mockery::mock(SMSService::class);
        $sms->shouldReceive('setSMSInstance')->once()->andReturnSelf();
        $sms->shouldNotReceive('get_balance');
        $sms->shouldReceive('send_code_with_pattern')->once()->andThrow(new RuntimeException('sensitive provider response'));

        try {
            $this->otp($sms)->handel_OTP();
            $this->fail('Expected handled SMS failure');
        } catch (OTPErrors $e) {
            $this->assertStringNotContainsString('sensitive provider response', $e->getMessage());
            $this->assertStringContainsString('سرویس پیامکی', $e->getMessage());
        }

        $this->assertFalse(Session::has(OTPService::OTP_TOKEN_SESSION_NAME));
        $this->assertDatabaseHas('sms_token', ['number' => '09999999998', 'count' => 1]);
        Log::shouldHaveReceived('warning')->with('OTP SMS provider request failed', [
            'exception_type' => RuntimeException::class,
            'error_code' => 0,
        ])->once();
    }

    public function test_missing_provider_key_is_rejected_without_network(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SMS provider is not configured.');
        (new SMSService())->setSMSInstance(null);
    }

    public function test_incoming_mode_does_not_query_provider_at_issuance(): void
    {
        $sms = Mockery::mock(SMSService::class);
        $sms->shouldNotReceive('setSMSInstance');
        $sms->shouldNotReceive('get_balance');
        $sms->shouldNotReceive('send_code_with_pattern');

        $this->expectException(\Illuminate\Http\Exceptions\HttpResponseException::class);
        $this->otp($sms, OTPService::GET_OTP)->handel_OTP();
    }

    public function test_inbox_failure_is_handled(): void
    {
        $sms = Mockery::mock(SMSService::class);
        $sms->shouldReceive('setSMSInstance')->once()->andReturnSelf();
        $sms->shouldReceive('get_received_message')->once()->andThrow(new RuntimeException('private response'));

        $this->expectException(OTPErrors::class);
        $this->expectExceptionMessage('سرویس پیامکی');
        $this->otp($sms)->get_message_list();
    }
}
