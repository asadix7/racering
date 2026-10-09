<?php

namespace App\Http\Controllers\api;

use App\Enums\CompetitionStatus;
use App\Enums\ParticipantStatus;
use App\Http\Controllers\Controller;
use App\Models\Competition\Competition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CompetitionRatingController extends Controller
{
    // Finished competitions older than this are no longer asked about
    public const PENDING_WINDOW_DAYS = 30;

    // The finished competition this participant still has to rate (null when none)
    public function pending()
    {
        $competition = $this->ratableCompetitions()
            ->where('updated_at', '>=', now()->subDays(self::PENDING_WINDOW_DAYS))
            ->latest('updated_at')
            ->first();

        if (is_null($competition)) {
            return ['ok' => true, 'competition' => null];
        }

        return [
            'ok'          => true,
            'competition' => [
                'id'        => $competition->id,
                'title'     => $competition->title,
                'thumbnail' => $competition->thumbnail('sm-thumb'),
                'url'       => $competition->url(),
                'host'      => optional($competition->user)->displayName(false),
                'host_url'  => optional($competition->user)->url(),
            ],
        ];
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'competition_id' => ['required', 'integer'],
            'value'          => ['required', 'numeric', 'between:0.5,5', function ($attribute, $value, $fail) {
                if (fmod($value * 2, 1) != 0) {
                    $fail('امتیاز باید مضربی از ۰٫۵ باشد');
                }
            }],
        ]);
        if ($validator->fails()) {
            return ['ok' => false, 'msg' => $validator->errors()->first()];
        }

        $competition = $this->ratableCompetitions()->find($request->competition_id);
        if (is_null($competition)) {
            return ['ok' => false, 'msg' => 'امکان امتیاز دادن به این مسابقه وجود ندارد'];
        }

        auth()->user()->ratePost($competition, (float) $request->value);

        return ['ok' => true, 'msg' => 'امتیاز شما ثبت شد'];
    }

    // Finished competitions the user took part in, hosted by someone else and not rated by them yet
    private function ratableCompetitions()
    {
        $user = auth()->user();

        return Competition::where('status', CompetitionStatus::FINISHED)
            ->where('user_id', '<>', $user->id)
            ->whereHas('participants', function ($query) use ($user) {
                $query->where('participant_type', $user->getMorphClass())
                    ->where('participant_id', $user->id)
                    ->where('status', '<>', ParticipantStatus::CANCELED);
            })
            ->whereDoesntHave('likes', function ($query) use ($user) {
                $query->where(['action' => 'rate', 'user_id' => $user->id]);
            });
    }
}
