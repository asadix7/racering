<?php

namespace App\Services\Competition;

use App\Http\Controllers\Dashboard\CompetitionController;
use App\Models\Competition\Competition;
use App\Rules\HTMLContent;
use App\Rules\TimeStamps\AfterNow;
use App\Services\AwardsManager;
use App\Services\CompetitionService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Settings changes made by a competition admin who does not have full access.
 * Only the field groups their permissions cover are taken from the input; everything else is ignored.
 */
class LimitedSettingsService
{
    public const LIMITED_FLAG = '_limited';

    private const GROUP_FIELDS = [
        'description'  => ['title', 'description', 'rules'],
        'postpone'     => ['start_at'],
        'entry_prizes' => ['awards'],
    ];

    public function __construct(
        protected CompetitionService $competitionService,
        protected AwardsManager $awardsManager,
    ) {
    }

    /** the subset of $input the current user may change, validated */
    public function filter(Competition $competition, array $input): array
    {
        $data = [];
        foreach (self::GROUP_FIELDS as $permission => $fields) {
            if (!$competition->canManage($permission)) {
                continue;
            }
            foreach ($fields as $field) {
                if (array_key_exists($field, $input)) {
                    $data[$field] = $input[$field];
                }
            }
        }

        if (isset($data['start_at']) && (int) $data['start_at'] !== (int) $competition->timestamp() && !$competition->canUpdateStartAt()) {
            throw new Exception('زمان شروع مسابقه غیرقابل تغییر است');
        }
        if (isset($data['awards']) && !$competition->canChangeAwards()) {
            unset($data['awards']);
        }
        if (empty($data)) {
            throw new Exception('شما به این بخش دسترسی ندارید');
        }

        Validator::make($data, [
            'title'       => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string', new HTMLContent(), 'max:10240'],
            'rules'       => ['sometimes', 'nullable', 'string', new HTMLContent(), 'max:10240'],
            'start_at'    => ['sometimes', 'required', 'integer', new AfterNow('ساعت و تاریخ شروع مسابقه')],
            'awards'      => ['sometimes', 'array', 'max:' . CompetitionController::MAX_NUMBERS_OF_AWARDS],
            'awards.*'    => ['nullable', 'integer', 'min:1000'],
        ], [], [
            'title'       => 'نام مسابقه',
            'description' => 'توضیحات',
            'rules'       => 'قوانین',
            'start_at'    => 'زمان شروع مسابقه',
            'awards'      => 'جوایز',
        ])->validate();

        if (isset($data['awards'])) {
            $this->validateAwards($competition, $data['awards']);
        }

        return $data;
    }

    /** same limits as the owner's settings form: ranks ≤ capacity and the creator's wallet covers the extra prize */
    private function validateAwards(Competition $competition, array $awards): void
    {
        $awards = collect($awards)->filter(fn ($a) => $a !== null && $a !== '');
        if ($awards->count() > (int) $competition->capacity) {
            throw new Exception("تعداد برندگان جوایز نمی‌تواند بیشتر از تعداد شرکت‌کنندگان ({$competition->capacity} نفر) باشد.");
        }

        $creator = $competition->creator();
        $extra   = $awards->sum() - $this->awardsManager->fetchOldFreezePrizeForAwards($creator, $competition);
        if ($extra > 0 && $creator->wallet < $extra) {
            throw new Exception('موجودی برگزار کننده برای پوشش جوایز کافی نیست.');
        }
    }

    /** apply a filtered payload (directly, or when the site admin approves a held revision) */
    public function apply(Competition $competition, array $data): void
    {
        DB::transaction(function () use ($competition, $data) {
            if (array_key_exists('title', $data)) {
                $competition->title = $data['title'];
            }
            if (array_key_exists('description', $data)) {
                $competition->content = $data['description'];
            }
            if (!empty($data['start_at'])) {
                $competition->start_at = Carbon::createFromTimestamp($data['start_at'], date_default_timezone_get())->toDateTimeString();
            }
            $competition->save();

            if (array_key_exists('rules', $data)) {
                $rules        = $competition->meta()->firstOrNew(['key' => 'rules']);
                $rules->value = $data['rules'] ?? '';
                $rules->save();
            }

            if ($competition->wasChanged('start_at') && $competition->isHaveParticipant()) {
                CompetitionApprovalService::applyStartAtPenalty($competition, false);
            }

            if (array_key_exists('awards', $data) && $competition->canChangeAwards()) {
                $this->competitionService
                    ->getStrategy($competition->typeSlug())
                    ->updateAwardsProcess($competition, $data, $competition->creator());
            }
        });
    }

    public static function isLimitedPayload(?array $payload): bool
    {
        return !empty($payload[self::LIMITED_FLAG]);
    }

    public static function permissionForField(string $field): ?string
    {
        foreach (self::GROUP_FIELDS as $permission => $fields) {
            if (in_array($field, $fields, true)) {
                return $permission;
            }
        }

        return null;
    }
}
