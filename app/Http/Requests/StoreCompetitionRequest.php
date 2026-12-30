<?php

namespace App\Http\Requests;

use App\Competition\CompetitionStrategyFactory;
use App\Competition\Traits\CancellationAssets;
use App\Competition\Traits\SiteOptions;
use App\Http\Controllers\Dashboard\CompetitionController;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Rules\HTMLContent;
use App\Rules\MaxTotalAwards;
use App\Rules\TimeStamps\AfterNow;
use App\Services\CompetitionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;


class StoreCompetitionRequest extends FormRequest
{

    use SiteOptions;
    use CancellationAssets;

    public function __construct(
        protected CompetitionService $competitionService
    ) {
        parent::__construct();
    }

    public static function COMPETITION_DEFAULT_RULES()
    {
        return [
            'title'           => ['required', 'string', 'max:255'],
            'rules'           => ['nullable', 'string', new HTMLContent(), 'max:61440'],
            'description'     => ['required', 'string', new HTMLContent(), 'max:10240'],
            'longitude'       => ['nullable', 'required_if:is_presence,1', 'numeric', 'between:-180,180'],
            'address'         => ['nullable', 'required_if:is_presence,1', 'string', 'max:255'],
            'province'        => ['nullable', 'required_if:is_presence,1', 'integer', 'exists:provinces,id'],
            'city'            => ['nullable', 'required_if:is_presence,1', 'integer', 'exists:cities,id'],
            'latitude'        => ['nullable', 'required_if:is_presence,1', 'numeric', 'between:-90,90'],
            'retryChances'    => ['nullable', 'array', 'max:' . CompetitionController::MAX_RETRIES],
            'retryChances.*'  => ['nullable', 'integer', 'min:' . CompetitionController::MIN_RETRY_PRICE, 'max:' . CompetitionController::MAX_RETRY_PRICE],
            'hasRetryChances' => ['nullable', 'boolean'],
            'platforms'       => ['nullable', 'array'],
            'platforms.*'     => ['integer', 'exists:consoles,id'],
            'is_private'      => ['nullable', 'boolean'],
            'is_presence'     => ['nullable', 'boolean'],
            'is_fake'     => ['nullable', 'boolean'],
            'third_place'     => ['nullable', 'boolean'],
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation()
    {
        $slug = $this->get('slug');
        $this->merge(['status' => 1]);
        $this->setPublishStatusInRequest();
        $this->generateSlug($slug);
        $this->calcGroupCapacity();
        $this->addViPRulesTORequest();
    }
    private function addViPRulesTORequest()
    {
        $AvailableTypes = array_column($this->competitionService->getAvailableTypes(), "id");
        $this->merge(['availableTypes' => $AvailableTypes]);

        // دریافت حداکثر ظرفیت از CompetitionService
        $maxCapacity = $this->competitionService->getMaxCapacity($this->get('game_type'));
        $this->merge(['max_capacity' => $maxCapacity]);

        $maxEntryPrice = $this->competitionService->getMaxEntryPrice();
        $this->merge(['maxEntryPrice' => $maxEntryPrice]);

        $maxTotalAwards = $this->competitionService->getMaxTotalAwards();
        $this->merge(['maxTotalAwards' => $maxTotalAwards]);

        $allowSentSMSToParticipants = $this->competitionService->getAllowSentSMSToParticipants();

        if (!$allowSentSMSToParticipants) {
            $this->offsetUnset('want_send_sms');
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $maxCapacity    = $this->input('max_capacity', CompetitionController::MAX_CAPACITY);
        $maxTotalAwards = $this->input('maxTotalAwards', CompetitionController::MAX_NUMBERS_OF_AWARDS);
        $maxEntryPrice  = $this->input('maxEntryPrice', CompetitionController::MAX_ENTRY_PRICE);
        $publish = request()->get('publish');
        $availableTypes = implode(',', $this->input('availableTypes', ['1'])); // پیش‌فرض به لیست مورد نظر




        $draftRule = \Illuminate\Validation\Rule::exists('competitions', 'id')
            ->where('user_id', $this->user()->id)->where('publish', 0);
        $slugRule = \Illuminate\Validation\Rule::unique('competitions', 'slug');
        if (filter_var($this->input('draft'), FILTER_VALIDATE_INT) && Competition::where('user_id', $this->user()->id)
            ->where('publish', 0)->whereKey($this->input('draft'))->exists()) {
            $slugRule->ignore((int) $this->input('draft'));
        }

        $rules = [
            'game_type' => [$publish ? 'required' : 'nullable', 'integer', 'in:' . $availableTypes], //
            'elimination_mode' => ['nullable', 'in:single,double'], //
            'capacity'  => ['required', 'integer', 'min:2', 'max:' . $maxCapacity],
            'awards'    => ['nullable', 'array', 'max:' . CompetitionController::MAX_NUMBERS_OF_AWARDS,
                new MaxTotalAwards($maxTotalAwards)],

            'entry_price' => ['nullable', 'integer', 'min:0', 'max:' . $maxEntryPrice],



            'awards.*'          => ['nullable', 'integer', 'min:1000'],
            'slug'              => ['required', 'string', 'max:255', $slugRule],
            'Acceptrules'       => [$publish ? 'required' : 'nullable', 'string', $publish ? 'accepted' : ''],
            'game_id'           => ['required', 'integer', 'exists:games,id'],
            'want_send_sms'     => ['nullable', 'boolean'],
            'have_restrictions' => ['nullable'],
            'gender'            => ['nullable'],
            'publish'           => ['nullable'],
            'draft'             => ['nullable', 'integer', $draftRule],
            'status'            => ['nullable', 'integer'],
            'restric_province'  => ['nullable', 'integer'],
            'restric_city'      => ['nullable', 'integer'],
            'min_age'           => ['nullable', 'integer'],
            'max_age'           => ['nullable', 'integer'],
            'ranking_from'      => ['nullable', 'integer'],
            'ranking_to'        => ['nullable', 'integer'],
            'start_at'          => ['required', 'integer', new AfterNow('ساعت و تاریخ شروع مسابقه')],
            'registration_deadline'          => ['nullable', 'integer', new AfterNow('ساعت و تاریخ مهلت ثبت‌نام'), function ($attribute, $value, $fail) {
                $start = request()->input('start_at');
                if ($start && (int) $value > (int) $start) {
                    $fail('مهلت ثبت نام نباید بعد از زمان شروع مسابقه باشد.');
                }
            }],
        ];


        if ($this->input('game_type') > CompetitionStrategyFactory::ELIMINATION_TYPE_NUMBER) {
            $rules["goal_difference"]   = ['required', 'integer'];
            $rules["face_to_face_game"] = ['required', 'integer'];
        }

        if ($this->input('game_type') == CompetitionStrategyFactory::GROUP_TYPE_NUMBER) {

            $rules["count_of_each_group_members"] = ['required', 'integer', 'min:2', 'max:' . $maxCapacity];
            $rules["count_of_each_group_goNext"]  = ['required', 'integer', 'min:1', 'max:' . $maxCapacity];
            $rules["count_of_group"]              = ['required', 'integer', 'min:1', 'max:' . $maxCapacity];
        }

        $defaultRules = self::COMPETITION_DEFAULT_RULES();

        return array_merge($defaultRules, $rules, \App\Services\Competition\TeamCompetitionSettings::rules());
    }

    public function attributes()
    {
        return [
            'Acceptrules' => 'قوانین را مطالعه کردم و میپذیرم',
            'start_at'      => 'زمان شروع مسابقه ',
            'registration_deadline' => 'مهلت ثبت نام',
            'want_send_sms' => 'مایل به ارسال پیامک ',
            'count_of_each_group_members' => 'تعداد شرکت کننده هرگروه',
        ];
    }

    private function calcGroupCapacity(): void
    {
        if ($this->get('game_type') == CompetitionStrategyFactory::GROUP_TYPE_NUMBER) {
            $capacity = $this->get('count_of_group') * $this->get('count_of_each_group_members');
            $this->merge(['capacity' => $capacity]);
        }
    }

    private function generateSlug(?string $slug): void
    {
        if (empty($slug)) {
            // اگر slug خالی است، یک slug جدید بر اساس آخرین ID مسابقه تولید کنید
            $lastId = Competition::orderBy('id', 'desc')->first()->id ?? 0;
            $slug   = "AT" . ($lastId + 1);
            $this->merge(['slug' => $slug]);
        }
    }

    private function setPublishStatusInRequest()
    {
        if (!$this->get('publish')) {
            $this->merge(['status' => CompetitionController::DRAFT_COMPETITION_STATUS]);
        }


    }


    public function withValidator(Validator $validator)
    {
        $validator->after(function ($validator) {


            if (!$validator->errors()->any()) {
                try {
                    \App\Services\Competition\TeamCompetitionSettings::validate($this->all());
                } catch (\Illuminate\Validation\ValidationException $exception) {
                    foreach ($exception->errors() as $field => $messages) {
                        foreach ($messages as $message) {
                            $validator->errors()->add($field, $message);
                        }
                    }
                }
            }

            $user = auth()->user(); // کاربر جاری

            $awards = collect($this->input('awards', [])); // جوایز مسابقه
            $capacity = (int) $this->input('capacity', 0);

            // Number of prize ranks can never exceed the number of participants
            if ($capacity > 0 && $awards->filter(fn ($a) => $a !== null && $a !== '')->count() > $capacity) {
                $validator->errors()->add('awards', "تعداد برندگان جوایز نمی‌تواند بیشتر از تعداد شرکت‌کنندگان ({$capacity} نفر) باشد.");
            }

            // بررسی موجودی برای هزینه‌های مختلف
            $this->validateBalanceWalletForCreateCompetition($user, $this->costBreakdown()['total'], $validator);

        });
    }

    /**
     * What the creator must have in the wallet to publish: prizes + site commission + cancellation fee.
     */
    public function costBreakdown(): array
    {
        $awards   = (int) collect($this->input('awards', []))->sum();
        $capacity = (int) $this->input('capacity', 0);

        $commission   = (int) $this->getSiteCommissionForCreateCompetition($capacity);
        $cancellation = $this->boolean('is_team') ? 0 : (int) $this->getCancellationPrice($capacity, (int) $this->input('entry_price', 0));

        return [
            'awards'       => $awards,
            'commission'   => $commission,
            'cancellation' => $cancellation,
            'total'        => $awards + $commission + $cancellation,
        ];
    }

    protected function validateBalanceWalletForCreateCompetition(User $user, $balanceMustHave, $validator)
    {
        if ($this->input('publish') && $user->wallet < $balanceMustHave) {
            $validator->errors()->add('wallet', 'موجودی شما برای پوشش هزینه های ایجاد مسابقه کافی نیست.');
        }
    }

    private function validateCancellationBalance(User $user, $cancellationPrice, $validator)
    {
        if ($this->input('publish') && $user->wallet < $cancellationPrice) {
            $validator->errors()->add('wallet', 'موجودی شما برای پوشش هزینه کنسلی کافی نیست.');
        }
    }

    private function validateAwards(User $user, $awards, $totalAwards, $capacity, $validator)
    {
        if ($awards->count() > $capacity) {
            $validator->errors()->add('awards', 'تعداد جوایز بیشتر از ظرفیت مسابقه است.');
        }

        if ($user->wallet < $totalAwards) {
            $validator->errors()->add('wallet', 'موجودی شما کمتر از مبلغ جوایز است.');
        }
    }

    private function getSiteCommissionForCreateCompetition(int $capacity)
    {
          $SiteCommission =  $this->competitionService->getSiteCommissionForCreateCompetition();
         return $this->calcSiteCommission($capacity, $SiteCommission);
    }

    private function getCancellationPrice(int $capacity, float $entryPrice)
    {
        if($entryPrice > 0){
            $cancellationSiteCommission =  $this->getCancellationSiteCommission();
            return $this->calcCancellationFee($capacity, $entryPrice, $cancellationSiteCommission);
        }
        return  0 ;
    }


}
