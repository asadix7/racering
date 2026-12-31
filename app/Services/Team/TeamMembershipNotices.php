<?php

namespace App\Services\Team;

use App\Enums\TeamCaptainPermission;
use App\Models\Team;
use App\Models\User;
use App\Notifications\Team\TeamMembershipNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Write notices inside the same locked transaction as the membership transition. */
final class TeamMembershipNotices
{
    public function offered(User $actor, User $member, Team $team, int $requestId, string $kind): void
    {
        if ($kind === 'invite') {
            $this->send($member, 'دعوت به عضویت تیم',
                'برای عضویت در تیم '.$team->name.' دعوت شده‌اید. دعوت را بررسی کنید.',
                'invite_received', $this->personal('#invitations'), $requestId);
        } elseif ($kind === 'request') {
            $owner = User::query()->find($team->owner_id);
            if ($owner && !$owner->is($actor)) {
                $this->send($owner, 'درخواست عضویت تیم',
                    'کاربر '.$member->username.' درخواست عضویت در تیم '.$team->name.' را ثبت کرد.',
                    'request_received', $this->management($owner, $team), $requestId);
            }
        }
    }

    public function responded(User $actor, User $member, Team $team, object $request, string $status): void
    {
        if (!in_array($status, ['accepted', 'rejected', 'transfer_ready'], true)) {
            throw new \LogicException('Unknown membership response.');
        }

        if ($request->kind === 'invite') {
            $recipient = User::query()->find($request->actor_id);
            if (!$recipient || $recipient->is($actor)) {
                return;
            }
            [$title, $text] = match ($status) {
                'accepted' => ['پذیرش دعوت تیم', 'کاربر '.$member->username.' دعوت عضویت در تیم '.$team->name.' را پذیرفت.'],
                'rejected' => ['رد دعوت تیم', 'کاربر '.$member->username.' دعوت عضویت در تیم '.$team->name.' را رد کرد.'],
                'transfer_ready' => ['پذیرش دعوت برای انتقال', 'کاربر '.$member->username.' دعوت تیم '.$team->name.' را پذیرفت؛ انتقال عضویت هنوز کامل نشده است.'],
            };
            $this->send($recipient, $title, $text, 'invite_'.$status, $this->management($recipient, $team), (int) $request->id);
        } elseif ($request->kind === 'request') {
            [$title, $text] = match ($status) {
                'accepted' => ['پذیرش درخواست عضویت', 'درخواست عضویت شما در تیم '.$team->name.' پذیرفته شد.'],
                'rejected' => ['رد درخواست عضویت', 'درخواست عضویت شما در تیم '.$team->name.' رد شد.'],
                'transfer_ready' => ['تأیید درخواست برای انتقال', 'درخواست عضویت شما در تیم '.$team->name.' تأیید شد؛ انتقال عضویت هنوز کامل نشده است.'],
            };
            $this->send($member, $title, $text, 'request_'.$status, $this->personal('#my-requests'), (int) $request->id);
        }
    }

    private function personal(string $anchor = ''): string
    {
        return route('dashboard.teams.membership.index', [], false).$anchor;
    }

    private function management(User $recipient, Team $team): string
    {
        // Do not link a former captain to a workspace they can no longer access.
        return Gate::forUser($recipient)->allows('hasCaptainCapability', [$team, TeamCaptainPermission::ManageMembership])
            ? route('dashboard.teams.membership.index', ['team' => $team->public_id], false)
            : $this->personal();
    }

    private function send(User $recipient, string $title, string $text, string $kind, string $url, int $requestId): void
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Membership notices require a domain transaction.');
        }
        if ($recipient->inactive || $recipient->isFullyBlocked()) {
            return;
        }

        // Every call is made after a new transition under the existing game/user/team
        // and request locks. Replays do not reach this point; rollback removes the
        // notification together with the domain write. Inbox broadcast is after commit.
        $recipient->notifyNow(new TeamMembershipNotice($title, $text, $kind, $url, $requestId));
    }
}
