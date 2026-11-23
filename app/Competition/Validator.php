<?php

namespace App\Competition;

use App\Competition\Traits\CancellationAssets;
use App\Competition\Traits\SiteOptions;
use App\Http\Controllers\Dashboard\CompetitionController;
use App\Http\Requests\StoreCompetitionRequest;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Rules\MaxTotalAwards;
use App\Rules\TimeStamps\AfterNow;
use App\Rules\TimeStamps\CompetitionTime;
use App\Services\AwardsManager;
use App\Services\Vip\VIPFeatures;
use Exception;
use Illuminate\Http\Request;

class Validator
{
    use SiteOptions;
    use CancellationAssets;


    protected $request;
    protected $user;

    public function __construct(
        Request $request,
        protected VIPFeatures $VIPFeatures,
        protected AwardsManager $awardsManager,
    ) {
        $this->request = $request;
        $this->user    = Auth()->user();
    }


    public function validateUpdateRequest(Competition $competition)
    {
        $this->validateCompetitionActive($competition);
        $this->checkIsOwner($competition, $this->user);

        $this->validateRequest($competition);
    }

    public function validateBalanceWithAwardsRules($data,User $user, $awards, $totalAwards)
    {
        if ($awards->count() > $data['capacity']) {
            throw new Exception('جوایز از ظرفیت مسابقه بیشتر است');
        }
        if ($user->wallet < $totalAwards) {
            throw new Exception('موجودی شما کمتر از مبلغ جوایز می باشد');
        }
    }


    public function validateCompetitionActive(Competition $competition)
    {
        if(isAdmin()){
            return true;
        }
        if ($competition->isEnd()) {
            throw new Exception('مسابقه تمام شده و شما دسترسی این کار را ندارید');
        }
    }
    /** the full settings form: owner, site admin or a competition admin with full access */
    public function checkIsOwner(Competition $competition, User $user)
    {
        if (!$competition->canManage(\App\Enums\CompetitionAdminPermission::FULL->value)) {
            throw new Exception('شما دسترسی این کار را ندارید');
        }
    }

    private function prepareForValidation($competition)
    {
        if ($competition->type()->get("type_id") == CompetitionStrategyFactory::GROUP_TYPE_NUMBER) {
            $capacity = $this->request->get('count_of_group') * $this->request->get('count_of_each_group_members');
            $this->request->merge(['capacity' => $capacity]);
        }
    }


    public function validateRequest($competition)
    {
        $this->prepareForValidation($competition);

        $VIPRules     = $this->addViPRulesTORequest($competition);
        $defaultRules = StoreCompetitionRequest::COMPETITION_DEFAULT_RULES();


        $rules = [
            'entry_price' => ['nullable', 'integer', 'min:0', 'max:' . CompetitionController::MAX_ENTRY_PRICE],

            'slug'          => ['nullable', 'string', 'max:255'],
            'awards.*'      => ['nullable', 'integer'],
            'want_send_sms' => ['nullable', 'boolean'],
            // The start field is disabled once the competition has started. In that
            // case it is not submitted, so an existing start time must not become
            // required again while updating unrelated settings.
            'start_at'      => [$competition->start_at && !$this->request->has('start_at') ? 'nullable' : (!$competition->isStarted() ? 'required' : 'nullable'), 'integer', new CompetitionTime($competition), new AfterNow('ساعت و تاریخ شروع مسابقه'),
            ],
            'registration_deadline' => ['nullable', 'integer', new AfterNow('ساعت و تاریخ مهلت ثبت‌نام'), function ($attribute, $value, $fail) use ($competition) {
                // Once a competition has started, its start time is no longer part of
                // the edit form. Do not compare a still-open registration deadline
                // with that historical start time and reject unrelated edits.
                if ($competition->isStarted()) {
                    return;
                }
                $start = $this->request->get('start_at');
                if ($start && (int) $value > (int) $start) {
                    $fail('مهلت ثبت نام نباید بعد از زمان شروع مسابقه باشد.');
                }
            }],
        ];

        $rules = array_merge($defaultRules, $rules);
        $rules = array_merge($rules, $VIPRules);


        if (isAdmin()) {
            // NOT Draft
            if ($competition->publish == 1) {
                $this->request->merge(['slug' => slugify($this->request->get('slug'))]);
                if ($competition->slug != $this->request->get('slug')) {
                    $rules['slug'][] = 'unique:competitions,slug';
                }
            }
        }

        $validator = \Illuminate\Support\Facades\Validator::make($this->request->all(), $rules);


        $this->withValidator($competition, $validator);


        $validator->setAttributeNames([
            'start_at'      => 'زمان شروع مسابقه ',
            'registration_deadline' => 'مهلت ثبت نام',
            'want_send_sms' => 'مایل به ارسال پیامک ',
            'count_of_each_group_members' => 'تعداد شرکت کننده هرگروه',
        ]);


        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }


    public function withValidator($competition, $validator)
    {
        $validator->after(function ($validator) use($competition) {

            $user = auth()->user(); // کاربر جاری
            $creator = $competition->creator();
            $awards = collect($this->request->get('awards', [])); // جوایز مسابقه
            $totalAwards = $awards->sum();

            $capacity = (int) $this->request->get('capacity', 0);

            // Number of prize ranks can never exceed the number of participants
            if ($capacity > 0 && $awards->filter(fn ($a) => $a !== null && $a !== '')->count() > $capacity) {
                $validator->errors()->add('awards', "تعداد برندگان جوایز نمی‌تواند بیشتر از تعداد شرکت‌کنندگان ({$capacity} نفر) باشد.");
            }

            $entryPrice = $competition->entry_price;
            if($this->request->filled('entry_price')){
                $entryPrice = $this->request->get('entry_price', 0);
            }

            $finalBalanceNeedForSiteCommission =  $this->calcFinalBalanceNeedForSiteCommission($competition, $capacity);
            $finalCancellationPrice =  $this->calcCalcCancellationFee($competition, $capacity, $entryPrice );

            $totalAwards -= $this->awardsManager->fetchOldFreezePrizeForAwards($creator, $competition );
            $balanceMustHave = $totalAwards + $finalBalanceNeedForSiteCommission + $finalCancellationPrice ;
            if ( $creator->wallet < $balanceMustHave) {
                $validator->errors()->add('wallet', 'موجودی شما برای پوشش هزینه های ایجاد مسابقه کافی نیست.');
            }
        });
    }




    private function addViPRulesTORequest($competition): array
    {
        $maxCapacity    = $this->VIPFeatures->getCompetitionFeatures()->getCapacityForType($competition->type()->get("type_id"));
        $MaxTotalAwards = $this->VIPFeatures->getCompetitionFeatures()->getMaxTotalAwards();
        $maxEntryPrice  = $this->VIPFeatures->getCompetitionFeatures()->getMaxEntryPrice();

        return [
            'capacity' => ['required', 'integer', 'min:2', 'max:' . $maxCapacity],
            'awards'   => ['nullable', 'array', 'max:' . CompetitionController::MAX_NUMBERS_OF_AWARDS,
                          new MaxTotalAwards($MaxTotalAwards)],
            'entry_price' => ['nullable', 'integer', 'min:0', 'max:' . $maxEntryPrice],

        ];
    }

    private function calcFinalBalanceNeedForSiteCommission(Competition $competition, int $capacity)
    {
        $SiteCommission =  $this->getSiteCommissionForCreateCompetition();
        $NewFeeMustHave =  $this->calcSiteCommission($capacity, $SiteCommission);
        $oldFeeForSiteCommission = $competition->getOldFeeForSiteCommission();
        return  $NewFeeMustHave - $oldFeeForSiteCommission ;
    }

    private function getSiteCommissionForCreateCompetition()
    {
        return $this->VIPFeatures->getCompetitionFeatures()->getCommission();
    }

    private function calcCalcCancellationFee($competition, int $capacity, $entryPrice)
    {

        $cancellationSiteCommission =  $this->getCancellationSiteCommission();
        $cancellationPrice = $this->calcCancellationFee($capacity, $entryPrice, $cancellationSiteCommission);

        /** @var User $creator */
        $creator = $competition->creator();
        $oldFreezeAssets =   $creator->fetchOldFrozenAssetsForCancellation($competition->id);
        return $cancellationPrice - $oldFreezeAssets;
    }

}
