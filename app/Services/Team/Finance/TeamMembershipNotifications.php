<?php

namespace App\Services\Team\Finance;

use App\Models\Team;
use App\Models\User;
use App\Notifications\Team\TeamMembershipFinanceNotice;
use Illuminate\Support\Facades\DB;

final class TeamMembershipNotifications
{
    public function tariffChanged(Team $team, int $amount): void
    {
        $this->assertTransaction();
        $text = 'تعرفه سالانه تیم '.e($team->name).' به '.number_format($amount).' تومان تغییر کرد. اعتبار دوره پرداخت‌شده قبلی تغییر نمی‌کند.';
        $ids = DB::table('team_memberships')->where('team_id', $team->id)
            ->orderBy('user_id')->lockForUpdate()->pluck('user_id');
        User::query()->whereIn('id', $ids)->where('inactive', 0)->orderBy('id')
            ->chunkById(100, function ($users) use ($text): void {
                foreach ($users as $user) {
                    if (!$user->isFullyBlocked()) {
                        $this->send($user, 'تغییر تعرفه عضویت تیم', $text, 'tariff_changed');
                    }
                }
            });
    }

    public function approved(User $member, Team $team): void
    {
        $this->assertTransaction();
        $this->send($member, 'تأیید درخواست عضویت',
            'درخواست عضویت در تیم '.e($team->name).' تأیید شد. پیش از پرداخت، مبلغ روز را بررسی و تأیید کنید.', 'payment_approved');
    }

    public function purchased(User $member, Team $team, int $amount, string $endsAt, bool $renewal): void
    {
        $this->assertTransaction();
        $title = $renewal ? 'تمدید عضویت تیم' : 'پرداخت عضویت تیم';
        $date = verta($endsAt)->format('Y/m/d H:i');
        $this->send($member, $title,
            'پرداخت '.number_format($amount).' تومان برای تیم '.e($team->name).' موفق بود. پایان اعتبار دوره: '.$date,
            $renewal ? 'renewed' : 'purchased');
    }

    public function lifecycle(User $member, Team $team, string $kind, string $deadline): void
    {
        $this->assertTransaction();
        $name = e($team->name);
        [$title, $text] = match ($kind) {
            'membership_grace' => ['انقضای عضویت تیم', 'اعتبار عضویت در تیم '.$name.' پایان یافت. مهلت تمدید: '.verta($deadline)->format('Y/m/d H:i')],
            'membership_expired' => ['خاتمه عضویت تیم', 'مهلت تمدید عضویت در تیم '.$name.' پایان یافت. عضویت خاتمه یافت؛ سوابق محفوظ است.'],
            'membership_expiry_held' => ['نیاز به تعیین تکلیف عضویت', 'مهلت عضویت در تیم '.$name.' پایان یافته است. وضعیت مالک یا آخرین عضو باید تعیین تکلیف شود.'],
            'membership_became_free' => ['عضویت رایگان تیم', 'دوره پرداخت‌شده تیم '.$name.' پایان یافت و عضویت بدون برداشت وجه ادامه دارد.'],
            default => throw new \LogicException('Unknown membership lifecycle notice.'),
        };
        $this->send($member, $title, $text, $kind);
    }

    private function send(User $recipient, string $title, string $text, string $kind): void
    {
        // Synchronous database write on the same connection. No queued external
        // delivery before commit. Call only from newly recorded domain transitions.
        $recipient->notifyNow(new TeamMembershipFinanceNotice($title, $text, $kind));
    }

    private function assertTransaction(): void
    {
        if (!app()->environment('testing') || DB::transactionLevel() === 0) {
            throw new \LogicException('Membership finance notices require a test-only domain transaction.');
        }
    }
}
