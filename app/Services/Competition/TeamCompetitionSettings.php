<?php

namespace App\Services\Competition;

use App\Models\Game;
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
            'team_refund_percentage' => ['exclude_unless:is_team,1', 'required', 'integer', 'between:0,100'],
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
            'publish' => ['required', 'in:0'],
            'status' => ['sometimes', 'in:6'],
            'registration_deadline' => ['required', 'integer', 'min:'.(now()->timestamp + 1)],
            'start_at' => ['required', 'integer', 'gte:registration_deadline'],
            'is_fake' => ['nullable', 'in:0'],
        ], [
            'publish.in' => 'مسابقات تیمی فعلاً فقط به صورت پیش‌نویس قابل ذخیره هستند.',
        ]);
        $validator->after(function ($validator) use ($data) {
            if (!$validator->errors()->has('game_id') && !Game::query()
                ->whereKey($data['game_id'])->where('publish', 1)->where('teams_enabled', true)->exists()) {
                $validator->errors()->add('game_id', 'رقابت تیمی برای این بازی فعال نیست.');
            }
        });
        $validator->validate();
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
            'team_refund_percentage' => (int) $data['team_refund_percentage'],
        ];
    }
}
