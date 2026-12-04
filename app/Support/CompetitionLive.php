<?php

namespace App\Support;

use App\Events\CompetitionUpdated;
use App\Models\Announcement;
use App\Models\Competition\Competition_logs;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\Medal;
use App\Models\Meta;
use App\Models\Participant;
use Illuminate\Support\Facades\Log;

/**
 * Collects changes made during a request and broadcasts one CompetitionUpdated
 * event per competition when the request ends. Never breaks the request.
 */
class CompetitionLive
{
    const BRACKET       = 'bracket';
    const RESULTS       = 'results';
    const RANKING       = 'ranking';
    const ANNOUNCEMENTS = 'announcements';
    const LOGS          = 'logs';
    const AWARDS        = 'awards';

    protected static $pending = [];
    protected static $hooked  = false;

    public static function register()
    {
        $matchSections = [self::BRACKET, self::RESULTS, self::RANKING];

        foreach ([Matches::class, GroupMatch::class, LeagueMatch::class] as $model) {
            $model::saved(function ($m) use ($matchSections) {
                static::touch($m->competition_id, $matchSections);
            });
            $model::deleted(function ($m) use ($matchSections) {
                static::touch($m->competition_id, $matchSections);
            });
        }

        Participant::saved(function ($p) {
            static::touch($p->competition_id, [self::RANKING, self::BRACKET]);
        });
        Participant::deleted(function ($p) {
            static::touch($p->competition_id, [self::RANKING, self::BRACKET]);
        });

        Announcement::saved(function ($a) {
            static::touch($a->competition_id, [self::ANNOUNCEMENTS]);
        });
        Announcement::deleted(function ($a) {
            static::touch($a->competition_id, [self::ANNOUNCEMENTS]);
        });

        // Prize amounts live in the competition's "Prizes" meta row
        $prizeMeta = function ($meta) {
            if ($meta->key === 'Prizes' && $meta->metable_type === 'Competitions') {
                static::touch($meta->metable_id, [self::AWARDS]);
            }
        };
        Meta::saved($prizeMeta);
        Meta::deleted($prizeMeta);

        Medal::saved(function ($m) {
            static::touch($m->competition_id, [self::AWARDS]);
        });
        Medal::deleted(function ($m) {
            static::touch($m->competition_id, [self::AWARDS]);
        });

        Competition_logs::created(function ($l) {
            static::touch($l->competition_id, [self::LOGS]);
        });
    }

    public static function touch($competitionId, array $sections)
    {
        if (empty($competitionId)) {
            return;
        }
        $current = static::$pending[$competitionId] ?? [];
        static::$pending[$competitionId] = array_values(array_unique(array_merge($current, $sections)));

        if (!static::$hooked) {
            static::$hooked = true;
            app()->terminating(function () {
                static::flush();
            });
        }
    }

    public static function flush()
    {
        $pending = static::$pending;
        static::$pending = [];
        foreach ($pending as $competitionId => $sections) {
            try {
                if (config('broadcasting.default') === 'null') {
                    continue;
                }
                event(new CompetitionUpdated($competitionId, $sections));
            } catch (\Throwable $e) {
                Log::warning('CompetitionLive broadcast failed: ' . $e->getMessage());
            }
        }
    }
}
