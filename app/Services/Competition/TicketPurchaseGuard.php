<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Models\UserProfileGame;
use App\Rules\CheckBanUser;
use App\Rules\Restrictions;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Server-side gate of a competition ticket purchase: decides whether the user may register and what the
 * order costs. Every purchase entry point (registration form and /api/pay) must go through prepare().
 */
class TicketPurchaseGuard
{
    /**
     * Validates the registration and overwrites the request's amount / data / orderable fields with
     * server-computed values.
     *
     * @throws Exception
     */
    public function prepare(Request $request, Competition $competition, User $user): void
    {
        abort_unless($competition->isVisible() && $competition->canViewPrivateCompetition($user), 404);

        if ($competition->is_team) {
            throw new Exception('ثبت‌نام مسابقات تیمی هنوز فعال نیست.');
        }

        if ($competition->is_fake) {
            throw new Exception("این مسابقه غیررسمی است و امکان ثبت‌نام ندارد.");
        }

        if ((int) $competition->status !== CompetitionStatus::SIGNING_UP || $competition->registrationDeadlinePassed()) {
            throw new Exception("ثبت‌نام این مسابقه فعال نیست.");
        }

        if ($user->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)) {
            throw new Exception("حساب این شما  برای شرکت در مسابقات مسدود شده است ، لطفا با پشتیبانی در تماس باشید .");
        }

        // A user without a real display name must provide one at registration
        $hasName   = filled($user->displayName) && $user->displayName != 'کاربرمهمان';
        $typedName = trim((string) $request->displayName);
        if (!$hasName && ($typedName === '' || $typedName === 'کاربرمهمان')) {
            throw new Exception("برای شرکت در مسابقه باید نام نمایشی خود را وارد کنید");
        }

        // Online competitions need the player's platform ID: either already saved in the profile
        // or typed in the registration form (BuyTicketCommand stores it)
        $typedId       = trim((string) $request->platformId);
        $needsPlatform = $this->lacksGameAccount($competition, $user);
        if ($needsPlatform && $typedId === '') {
            throw new Exception("برای شرکت در این مسابقه آنلاین باید آی‌دی خود را در پلتفرم بازی وارد کنید");
        }

        // A platform ID typed at registration must not already belong to another player
        if ($typedId !== '' && $needsPlatform
            && UserProfileGame::isTakenByAnother($typedId, $competition->consoles()->pluck('consoles.id'), $user->id)) {
            throw new Exception("این آی‌دی قبلاً توسط کاربر دیگری ثبت شده است. لطفاً آی‌دی صحیح خود را وارد کنید");
        }

        $rules = ['checkUserBan' => [new CheckBanUser($competition)]];
        if ($competition->restrictions()->exists()) {
            $rules['restriction'] = [new Restrictions($competition)];
        }

        $validator = Validator::make(
            ['checkUserBan' => $user, 'restriction' => $user],
            $rules
        );
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $this->applyPrice($request, $competition, $user);
    }

    private function lacksGameAccount(Competition $competition, User $user): bool
    {
        if (!$competition->isOnline()) {
            return false;
        }

        $consoles = $competition->consoles()->get()->pluck('id');

        return $user->profileGames->whereIn('console_id', $consoles)->count() <= 0;
    }

    private function applyPrice(Request $request, Competition $competition, User $user): void
    {
        // Same morph type participateAction() writes ('User' alias); a hard-coded "user" would
        // not match on a case-sensitive collation and the count would always be 0.
        $owned = $competition->participants()
            ->where('participant_type', $user->getMorphClass())
            ->where('participant_id', $user->id)
            ->count();

        $chances = $competition->retryChances();
        $prices  = $chances ? array_values(array_map('intval', (array) json_decode($chances->value, true))) : [];

        if (empty($chances) && $owned > 0) {
            throw new Exception('شما قبلا ثبت‌نام کرده‌اید.');
        }

        // retries = how many extra سهم this order buys on top of the first one of this order.
        // A user who is already registered has no "first" left: the order buys retries + 1
        // of their next سهم (e.g. owns 1 -> retries=1 buys the 2nd and 3rd together).
        $retries       = max((int) $request->get('retries'), 0);
        $ticketsInOrder = $retries + 1;
        $maxTickets    = count($prices) + 1;

        if (empty($chances)) {
            if ($retries > 0) {
                throw new Exception('برای این مسابقه سهمیه اضافه تعریف نشده است .');
            }
            $amount = $competition->price();
        } else {
            if ($owned >= $maxTickets) {
                throw new Exception('سهمیه مجدد برا شما به پایان رسیده ');
            }
            if ($owned + $ticketsInOrder > $maxTickets) {
                throw new Exception(
                    sprintf('شما فقط می‌توانید %d سهم دیگر در این مسابقه ثبت‌نام کنید.', $maxTickets - $owned)
                );
            }

            $amount = $owned === 0
                // first order: entry price + the first $retries extra prices
                ? $competition->price($retries > 0 ? ['retries' => $retries - 1] : null)
                // already registered: sum the prices of the next $ticketsInOrder سهم
                : array_sum(array_slice($prices, $owned - 1, $ticketsInOrder));
        }

        if ($competition->remainingCapacity() < $ticketsInOrder) {
            throw new Exception('ظرفیت این مسابقه تکمیل شده است.');
        }

        $request->merge([
            'orderable_type' => $competition->getMorphClass(),
            'orderable_id'   => $competition->id,
            'retries'        => $retries,
            'data'           => ['retries' => $retries],
            'amount'         => (int) $amount,
        ]);
    }
}
