<?php

namespace App\Services\Competition;

use App\Models\Game;
use App\Services\Team\TeamSettings;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class TeamCompetitionSettings
{
    public const FIELDS = ['team_starter_count', 'team_reserve_count', 'team_refund_percentage'];

    public static function rules(): array
    {
        return [
            'is_team' => ['sometimes', 'boolean'],
            'team_starter_count' => ['exclude_unless:is_team,1', 'required', 'integer', 'min:1', 'max:65535'],
            'team_reserve_count' => ['exclude_unless:is_team,1', 'required', 'integer', 'min:0', 'max:65535'],
            // Legacy organizer input is ignored, including on prepay and cached draft replay.
            'team_refund_percentage' => ['exclude'],
            'team_refund_policy_quote' => ['exclude_unless:is_team,1', 'sometimes', 'required', 'integer', 'between:0,100'],
        ];
    }

    public static function validate(array $data): void
    {
        Validator::make($data, self::rules())->validate();

        if (!($data['is_team'] ?? false)) {
            return;
        }

        $validator = Validator::make($data, [
            'game_id' => ['required', 'integer'],
            'publish' => ['required', 'in:0,1'],
            'status' => ['sometimes', 'in:'.((string) ($data['publish'] ?? 0) === '1' ? '1' : '6')],
            'registration_deadline' => ['required', 'integer', 'min:'.(now()->timestamp + 1)],
            'start_at' => ['required', 'integer', 'gte:registration_deadline'],
            'is_fake' => ['nullable', 'in:0'],
        ], [
            'publish.in' => 'وضعیت انتشار مسابقه معتبر نیست.',
        ]);
        $validator->after(function ($validator) use ($data) {
            if (!$validator->errors()->has('game_id') && !Game::query()
                ->whereKey($data['game_id'])->where('publish', 1)->where('teams_enabled', true)->exists()) {
                $validator->errors()->add('game_id', 'رقابت تیمی برای این بازی فعال نیست.');
            }
        });
        $validator->validate();

        if ((string) $data['publish'] !== '1') {
            return;
        }

        if (array_key_exists('team_refund_policy_quote', $data)
            && (int) $data['team_refund_policy_quote'] !== self::refundPercentage()) {
            throw ValidationException::withMessages(['team_refund_policy_quote' => 'سیاست بازپرداخت تغییر کرده است. صفحه را دوباره باز کنید.']);
        }

        // Team publication supports public, unrestricted competitions.
        // Do not accept unsupported terms even through prepay or direct service calls.
        Validator::make($data, [
            'entry_price' => ['nullable', 'integer', 'between:0,9999999999999'],
            'awards' => ['nullable', 'array'],
            'awards.*' => ['nullable', 'integer', 'between:1000,9999999999999'],
            'hasRetryChances' => ['nullable', 'in:0'],
            'retryChances' => ['nullable', 'array'],
            'retryChances.*' => ['nullable', 'integer', 'in:0'],
            'have_restrictions' => ['nullable', 'in:0'],
            'is_private' => ['nullable', 'in:0'],
            'want_send_sms' => ['nullable', 'in:0'],
        ], [
            'in' => 'انتشار مسابقات تیمی خصوصی یا دارای محدودیت انفرادی، تلاش مجدد یا پیامک مجاز نیست.',
        ])->validate();
    }

    public static function refundPercentage(): int
    {
        return app(TeamSettings::class)->defaults()['competition_refund_percentage'];
    }

    public static function attributes(array $data): array
    {
        if (!($data['is_team'] ?? false)) {
            return ['is_team' => 0];
        }

        return [
            'is_team' => 1,
            'team_starter_count' => (int) $data['team_starter_count'],
            'team_reserve_count' => (int) $data['team_reserve_count'],
            // CompetitionService holds the shared TeamSettings lock at publication.
            // Never use the organizer input or the earlier draft's percentage.
            'team_refund_percentage' => self::refundPercentage(),
        ];
    }
}
