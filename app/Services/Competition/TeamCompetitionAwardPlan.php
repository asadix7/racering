<?php

namespace App\Services\Competition;

use App\Models\Competition\Competition;
use App\Models\Participant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Pure allocation validation; never credits wallets or infers eligibility from current membership. */
final class TeamCompetitionAwardPlan
{
    /**
     * @param array<int, array{mode:string,shares?:array<int,int>}> $allocation Rank-keyed allocation.
     * @return list<array{participant_id:string,team_id:int,rank:int,amount:int,mode:string,shares:array}>
     */
    public function build(Competition $competition, array $allocation): array
    {
        if (!app()->environment('testing') || !$competition->exists) {
            $this->fail('تخصیص آزمایشی جایزه در دسترس نیست.');
        }

        return DB::transaction(function () use ($competition, $allocation): array {
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            if (!$competition->is_team || (int) $competition->status !== \App\Enums\CompetitionStatus::FINISHED
                || !$competition->end_at) {
                $this->fail('نتایج نهایی مسابقه تیمی الزامی است.');
            }
            $prizes = $competition->normalizedPrizes();
            $participants = $competition->participants()->orderBy('id')->lockForUpdate()->get();
            if ($participants->contains(fn ($p) => !$p->isTeam())) {
                $this->fail('شرکت‌کنندگان مسابقه معتبر نیستند.');
            }
            $ranked = $participants->filter(fn ($p) => (int) $p->placement > 0
                && (int) $p->getRawOriginal('status') !== \App\Enums\ParticipantStatus::CANCELED);
            if ($ranked->pluck('placement')->map(fn ($rank) => (int) $rank)->unique()->count() !== $ranked->count()) {
                $this->fail('رتبه‌های نهایی تکراری هستند.');
            }
            $byRank = $ranked->keyBy(fn ($p) => (int) $p->placement);
            $result = [];
            foreach ($prizes as $index => $prize) {
                $rank = $index + 1;
                $amount = $prize['amount'] ?? null;
                if (!is_int($amount) || $amount < 1 || $amount > 9_999_999_999_999) {
                    $this->fail('مبلغ جایزه معتبر نیست.');
                }
                $participant = $byRank->get($rank);
                if (!$participant || !isset($allocation[$rank]) || !is_array($allocation[$rank])) {
                    $this->fail('برنده یا روش تخصیص جایزه مشخص نشده است.');
                }
                $choice = $allocation[$rank];
                $mode = $choice['mode'] ?? null;
                $shares = $choice['shares'] ?? [];
                if (!is_array($shares) || array_diff(array_keys($choice), ['mode', 'shares'])) {
                    $this->fail('ساختار تخصیص معتبر نیست.');
                }
                if ($mode === 'team') {
                    if ($shares !== []) {
                        $this->fail('جایزه تیمی نباید سهم شخصی داشته باشد.');
                    }
                } elseif ($mode === 'players') {
                    $eligible = $this->played($competition, $participant);
                    $sum = 0;
                    foreach ($shares as $id => $share) {
                        if (!is_int($id) || !in_array($id, $eligible, true) || !is_int($share)
                            || $share < 1 || $share > $amount - $sum) {
                            $this->fail('بازیکن یا مبلغ سهم معتبر نیست.');
                        }
                        $sum += $share;
                    }
                    if ($sum !== $amount) {
                        $this->fail('مجموع سهم بازیکنان باید برابر مبلغ جایزه باشد.');
                    }
                    ksort($shares, SORT_NUMERIC);
                } else {
                    $this->fail('روش تخصیص جایزه معتبر نیست.');
                }
                $result[] = ['participant_id' => $participant->id, 'team_id' => (int) $participant->participant_id,
                    'rank' => $rank, 'amount' => $amount, 'mode' => $mode, 'shares' => $shares];
            }
            if (count($allocation) !== count($result)) {
                $this->fail('تخصیص اضافی برای رتبه نامعتبر است.');
            }

            return $result;
        }, 3);
    }

    private function played(Competition $competition, Participant $participant): array
    {
        $matches = [
            'elimination' => $competition->CompetitionEliminationMatches()->pluck('id')->map(fn ($id) => (string) $id)->all(),
            'group' => $competition->CompetitionGroupMatches()->pluck('id')->map(fn ($id) => (string) $id)->all(),
            'league' => $competition->CompetitionLeagueMatches()->pluck('id')->map(fn ($id) => (string) $id)->all(),
        ];
        $rows = DB::table('team_match_appearances as a')
            ->join('team_competition_roster_revisions as r', 'r.id', '=', 'a.roster_revision_id')
            ->where('r.participant_id', $participant->id)->lockForUpdate()
            ->get(['a.match_kind', 'a.match_id', 'a.player_ids']);
        $ids = [];
        foreach ($rows as $row) {
            if (!in_array((string) $row->match_id, $matches[$row->match_kind] ?? [], true)) {
                $this->fail('سابقه حضور بازیکنان ناسازگار است.');
            }
            foreach (json_decode($row->player_ids, true, 512, JSON_THROW_ON_ERROR) as $id) {
                if (!is_int($id) || $id < 1) {
                    $this->fail('شناسه بازیکن معتبر نیست.');
                }
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['awards' => $message]);
    }
}
