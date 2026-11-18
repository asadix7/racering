<?php

namespace App\Competition\Commands\Frontend;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\Interfaces\Command;
use App\Competition\Traits\CancellationAssets;
use App\Enums\UserRestrictionType;
use App\Http\Controllers\api\WalletController;
use App\Models\Competition\Competition;
use App\Models\Order;
use App\Models\User;
use App\Rules\CheckBanUser;
use App\Rules\Restrictions;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class BuyTicketCommand implements Command
{
    use CompetitionMatchesTrait;
    use CancellationAssets;

    public const LOG_PER_PAGE = 15;

protected ?User $user;
    protected $request;
    private $selectedTime;

    /**
     * @param  Request  $request
     * @param  Competition $competition
     * @return array
     */

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function execute($competition)
    {
        $this->user = Auth::user();

        // مسابقات تایید نشده توسط مدیریت قابل ثبت نام نیستند (درگاه پرداخت هم همین را بررسی می‌کند)
        abort_unless($competition->isVisible(), 404);

        if ($competition->is_fake) {
            throw new Exception("این مسابقه غیررسمی است و امکان ثبت‌نام ندارد.");
        }

        $this->intiValidator($competition);
        $displayName= trim((string) $this->request->displayName);
        $currentName = $this->user->displayName;
        if ($displayName !== '' && (!filled($currentName) || $currentName == 'کاربرمهمان'))
        {
            $this->user->update(['displayName'=>$displayName]);
        }
        $id= trim((string) $this->request->platformId);
        if ($id !== '')
        {
            $competition_consoles = $competition->consoles()->get()->pluck("id");

            foreach($competition_consoles as $console_id){
            $console = $this->user->profileGames()->where('console_id',$console_id)->first();
            if(!$console)
            {
                $this->user->profileGames()->create(['console_id'=> $console_id, 'account_name'=>$id]);

            }
        }
        }
        /** @var WalletController $payment */
        $payment = app()->make(WalletController::class);

        // pass request to api/WalletController::pay() method for Gateway


        $result = $payment->pay($this->request);
        $this->FrozenAssetsForEntrance($competition,$competition->creator(),$this->request->amount);
        return $result;

    }

    private function intiValidator($competition)
    {

        $current_user = $this->user;

        if(empty($current_user)){
            throw new Exception("لطفا به حساب کاربری خود وارد شوید یا ثبت‌نام کنید");

        }

        $fullBlockRestrictions = $current_user->userRestrictions->where("restriction_type", UserRestrictionType::COMPETITION_BLOCK->value)->isNotEmpty();
        if ($fullBlockRestrictions) {
            throw new Exception("حساب این شما  برای شرکت در مسابقات مسدود شده است ، لطفا با پشتیبانی در تماس باشید .");

        }

        // A user without a real display name must provide one at registration
        $hasName = filled($current_user->displayName) && $current_user->displayName != 'کاربرمهمان';
        $typedName = trim((string) $this->request->displayName);
        if (!$hasName && ($typedName === '' || $typedName === 'کاربرمهمان')) {
            throw new Exception("برای شرکت در مسابقه باید نام نمایشی خود را وارد کنید");
        }

        // Online competitions need the player's platform ID: either already saved in the profile
        // or typed in the registration form (execute() stores it)
        if ($this->dontHaveGameAccount($competition, $current_user) && trim((string) $this->request->platformId) === '') {
            throw new Exception("برای شرکت در این مسابقه آنلاین باید آی‌دی خود را در پلتفرم بازی وارد کنید");
        }

        // A platform ID typed at registration must not already belong to another player
        $typedId = trim((string) $this->request->platformId);
        if ($typedId !== '' && $this->dontHaveGameAccount($competition, $current_user)
            && \App\Models\UserProfileGame::isTakenByAnother($typedId, $competition->consoles()->pluck('consoles.id'), $current_user->id)) {
            throw new Exception("این آی‌دی قبلاً توسط کاربر دیگری ثبت شده است. لطفاً آی‌دی صحیح خود را وارد کنید");
        }



        //add competition info to request
        $this->request->merge([
            'orderable_type' => $competition->getMorphClass(),
            'orderable_id'   => $competition->id,
            'restriction'    => $current_user,
            'checkUserBan'   => $current_user,
        ]);





        //setup rules
        $rules = [
            'retries'      => ['nullable', 'integer'],
            'checkUserBan' => [new CheckBanUser($competition)],
        ];
        // add amount and data fields to request & rules
        $rules = $this->checkRetries($competition, $current_user, $rules);


        //check restrictions for register to competition
        $rules = $this->addCompetitionRestrictionsRules($competition, $rules);



        //validate data
        $validator = Validator::make($this->request->all(), $rules);

        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }



    }

    // set rules for limitation age -rate
    private function addCompetitionRestrictionsRules($competition, $rules)
    {
        if ($competition->restrictions()->exists()) {
            $rules['restriction'] = [new Restrictions($competition)];
        }
        return $rules;
    }
    // dontHaveGameAccount
    private function dontHaveGameAccount(Competition $competition, $current_user)
    {

        if(!$competition->isOnline()){
            return false;
        }

        $competition_consoles = $competition->consoles()->get()->pluck("id");

        /** @var User $current_user */
        if ($current_user->profileGames->whereIn('console_id', $competition_consoles)->count() <= 0) {
            return true;
        }
        return false;
    }


    private function checkRetries(Competition $competition, $current_user, $rules)
    {
        // Same morph type participateAction() writes ('User' alias); a hard-coded "user" would
        // not match on a case-sensitive collation and the count would always be 0.
        $countOfTicketsOrdered = $competition->participants()
            ->where("participant_type", $current_user->getMorphClass())
            ->where("participant_id", $current_user->id)
            ->count();


        // دریافت شانس‌ها و حداکثر تعداد مجاز
        $chances = $competition->retryChances();
        $chancesPrice = $chances ? json_decode($chances->value, true) : [];
        $chanceKeysBase = array_keys($chancesPrice);
        $chanceKeys = array_map(fn($key) => $key + 1, $chanceKeysBase); // ایندکس از 1 شروع می‌شود
        $maxChances = ($chances && !empty($chanceKeys)) ? max($chanceKeys) : 1;
        $haveManyExtraTicketBuy = $countOfTicketsOrdered > 0 ? ($countOfTicketsOrdered - 1) : 0;

        if (empty($chances) && $countOfTicketsOrdered > 0) {
            throw new \Exception('شما قبلا ثبت‌نام کرده‌اید.');
        }


        // retries = how many extra سهم this order buys on top of the first one of this order.
        // A user who is already registered has no "first" left: the order buys retries + 1
        // of their next سهم (e.g. owns 1 -> retries=1 buys the 2nd and 3rd together).
        $requested_retries = max((int) $this->request->get('retries'), 0);
        $ticketsInOrder    = $requested_retries + 1;
        $prices            = array_values(array_map('intval', $chancesPrice));
        $maxTotalTickets   = count($prices) + 1;

        if (empty($chances)) {
            if ($requested_retries > 0) {
                throw new \Exception('برای این مسابقه سهمیه اضافه تعریف نشده است .');
            }
            $this->request->merge(['amount' => $competition->price(), 'data' => ['retries' => 0]]);
            return $rules;
        }

        if ($countOfTicketsOrdered >= $maxTotalTickets) {
            throw new \Exception('سهمیه مجدد برا شما به پایان رسیده ');
        }

        if ($countOfTicketsOrdered + $ticketsInOrder > $maxTotalTickets) {
            throw new \Exception(
                sprintf('شما فقط می‌توانید %d سهم دیگر در این مسابقه ثبت‌نام کنید.', $maxTotalTickets - $countOfTicketsOrdered)
            );
        }

        if ($countOfTicketsOrdered === 0) {
            // first order: entry price + the first $requested_retries extra prices
            $amount = $competition->price($requested_retries > 0 ? ['retries' => $requested_retries - 1] : null);
        } else {
            // already registered: sum the prices of the next $ticketsInOrder سهم
            $amount = array_sum(array_slice($prices, $countOfTicketsOrdered - 1, $ticketsInOrder));
        }

        $this->request->merge([
            'retries' => $requested_retries,
            'data'    => ['retries' => $requested_retries],
            'amount'  => $amount,
        ]);

        return $rules;
    }



    private function checkRetriesOld(Competition $competition, $current_user, $rules)
    {


        if ($this->request->filled('retries')) {
            $chances = $competition->retryChances();
            if (!is_null($chances)) {
                $selected_retries_index = (int) $this->request->get('retries') - 1;
                $chanceKeys             = array_keys(json_decode($chances->value, true));
                $chanceKeys             = array_map(function ($key) {
                    return $key + 1;
                }, $chanceKeys);
                $this->request->merge([
                    'retries' => $this->request->get('retries'),
                ]);
                $rules['retries'][] = 'in:' . implode(',', $chanceKeys);


                $this->request->merge([
                    'data'   => ['retries' => $this->request->get('retries')],
                    'amount' => $competition->price(['retries' => $selected_retries_index]),
                ]);
            }
        } else {
            $this->request->merge([
                'amount' => $competition->price(),
            ]);
        }



        return $rules;
    }

    private function wantExtraTicket()
    {
        return $this->request->get('retries') > 0 ;
    }
}
