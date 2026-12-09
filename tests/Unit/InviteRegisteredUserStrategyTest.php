<?php

namespace Tests\Unit;

use App\Competition\Commands\InviteUser\InviteRegisteredUserStrategy;
use App\Models\Competition\Competition;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class InviteRegisteredUserStrategyTest extends TestCase
{
    public function test_mail_transport_failure_preserves_successful_invitation_result(): void
    {
        $competition = new Competition();
        $exception = class_exists(TransportException::class)
            ? new TransportException('Mail server unavailable')
            : new \Swift_TransportException('Mail server unavailable');

        $strategy = $this->getMockBuilder(InviteRegisteredUserStrategy::class)
            ->setConstructorArgs([$competition, null])
            ->onlyMethods(['inviteUser'])
            ->getMock();
        $strategy->expects($this->once())
            ->method('inviteUser')
            ->willThrowException($exception);

        Log::shouldReceive('error')->once()->with('خطا در ارسال ایمیل', [
            'error' => 'Mail server unavailable',
        ]);

        $this->assertSame([
            'ok' => true,
            'msg' => 'دعوت انجام شد، اما ارسال ایمیل با خطا مواجه شد.',
        ], $strategy->invite(null));
    }
}
