<?php

namespace App\Competition\Traits\Match;

use App\Competition\Strategies\GroupBaseCompetitionStrategy;

trait GroupRanking
{


    protected function calculateGroupRankings($groupMatches, $priority = 'face_to_face_game')
    {
        // مقدمه: ساختار داده برای نگهداری اطلاعات رتبه‌بندی
        $rankings = [];
        foreach ($groupMatches as $match) {
            // اطمینان حاصل کنید که برای هر شرکت‌کننده یک ورودی در آرایه rankings وجود دارد
            if (!isset($rankings[$match->host_id])) {
                $host                      = $match->host()->first();
                $hostUserId                = $host->isTeam() ? null : $match->host->user->id; // یا $match->host->user->uuid برای استفاده از uuid
                $rankings[$match->host_id] = [
                    'userId'                   => $hostUserId,
                    'Name'                     => $host->displayName(),
                    'participant_id'           => $host->id,
                    'points'                   => 0,
                    'countOfGame'              => 0,
                    'countOfGameWins'              => 0,
                    'countOfGameLose'              => 0,
                    'countOfGameDraw'              => 0,
                    'goalDifference'           => 0,
                    'headToHead'               => 0,
                    'headToHeadGoalDifference' => 0,
                    'participant'=> $host
                ];
            }
            if (!isset($rankings[$match->guest_id])) {
                $guest = $match->guest()->first();

                $guestUserId                = $guest->isTeam() ? null : $match->guest->user->id; // یا $match->guest->user->uuid برای استفاده از uuid
                $rankings[$match->guest_id] = [
                    'userId'                   => $guestUserId,
                    'Name'                     => $guest->displayName(),
                    'participant_id'           => $guest->id,
                    'countOfGame'              => 0,
                    'countOfGameWins'              => 0,
                    'countOfGameLose'              => 0,
                    'countOfGameDraw'              => 0,
                    'points'                   => 0, 'goalDifference' => 0, 'headToHead' => 0,
                    'headToHeadGoalDifference' => 0,
                    'participant'=> $guest

                ];

            }

            if (is_null($match->end_at)) {
                continue;
            }

            $rankings[$match->host_id]['countOfGame']  += 1;
            $rankings[$match->guest_id]['countOfGame'] += 1;

            $rankings[$match->guest_id]['countOfGameWins'] +=0;
            $rankings[$match->guest_id]['countOfGameLose'] +=0;
            $rankings[$match->guest_id]['countOfGameDraw'] +=0;



            // محاسبه تفاضل گل
            $goalDifference = $match->host_score - $match->guest_score;

            // افزودن تفاضل گل
            $rankings[$match->host_id]['goalDifference'] += $goalDifference;
            $rankings[$match->guest_id]['goalDifference'] -= $goalDifference;

            // افزودن امتیازات بر اساس نتیجه بازی
            if ($goalDifference > 0) { // برد میزبان
                $rankings[$match->host_id]['points'] += GroupBaseCompetitionStrategy::POINT_FOR_WIN_EACH_GAME;
                $rankings[$match->host_id]['countOfGameWins'] +=1;
                $rankings[$match->guest_id]['countOfGameLose'] +=1;

            } elseif ($goalDifference < 0) {
                // برد مهمان
                $rankings[$match->guest_id]['points'] += GroupBaseCompetitionStrategy::POINT_FOR_WIN_EACH_GAME;
                $rankings[$match->guest_id]['countOfGameWins'] +=1;
                $rankings[$match->host_id]['countOfGameLose'] +=1;

            } else { // مساوی
                $rankings[$match->host_id]['points']  += GroupBaseCompetitionStrategy::POINT_FOR_DRAW_EACH_GAME;
                $rankings[$match->guest_id]['points'] += GroupBaseCompetitionStrategy::POINT_FOR_DRAW_EACH_GAME;
                $rankings[$match->guest_id]['countOfGameDraw'] +=1;
                $rankings[$match->host_id]['countOfGameDraw'] +=1;
            }

            // برای headToHead، ممکن است نیاز به منطق پیچیده‌تری باشد برای مدیریت بازی‌های رو در رو
            // این بخش نیازمند جزئیات بیشتری است و بستگی به چگونگی تعریف "رو در رو" دارد
        }
        // اگر نیاز به محاسبه نتایج بازی‌های رو در رو دارید، باید کد اضافی برای آن بخش نوشته شود
        $this->calculateHeadToHead($groupMatches, $rankings);

        if ($priority == "face_to_face_game") {
            usort($rankings, function ($a, $b) {
                // اولویت با امتیازات
                if ($a['points'] != $b['points']) {
                    return $b['points'] - $a['points'];
                }

                // اگر امتیازات مساوی بود، بررسی نتایج بازی‌های رو در رو
                if ($a['headToHead'] != $b['headToHead']) {
                    return $b['headToHead'] - $a['headToHead'];
                }

                // در نهایت، استفاده از تفاضل گل برای تعیین رتبه
                return $b['goalDifference'] - $a['goalDifference'];
            });
        } else {
            usort($rankings, function ($a, $b) {
                // اولویت با امتیازات
                if ($a['points'] != $b['points']) {
                    return $b['points'] - $a['points'];
                }

                // اگر امتیازات مساوی بود، بررسی نتایج بازی‌های رو در رو
                if ($a['goalDifference'] != $b['goalDifference']) {
                    return $b['goalDifference'] - $a['goalDifference'];
                }
                // در نهایت، استفاده از تفاضل گل برای تعیین رتبه
                return $b['headToHead'] - $a['headToHead'];
            });
        }
        return $rankings;
    }

    protected function calculateHeadToHead(&$groupMatches, &$rankings)
    {
        // بازنویسی مقادیر headToHead و headToHeadGoalDifference
        foreach ($rankings as &$ranking) {
            $ranking['headToHead']               = 0;
            $ranking['headToHeadGoalDifference'] = 0;
        }
        unset($ranking);

        foreach ($groupMatches as $match) {
            $hostId         = $match->host_id;
            $guestId        = $match->guest_id;
            $goalDifference = $match->host_score - $match->guest_score;

            // فقط اگر تیم‌ها امتیاز کلی برابر داشته باشند، نتایج رو در رو مورد بررسی قرار گیرد
            if ($rankings[$hostId]['points'] == $rankings[$guestId]['points']) {
                if ($goalDifference > 0) { // برد میزبان
                    $rankings[$hostId]['headToHead']  += 3;
                    $rankings[$guestId]['headToHead'] += 0; // این خط می‌تواند حذف شود چون تغییری ایجاد نمی‌کند
                } elseif ($goalDifference < 0) { // برد مهمان
                    $rankings[$guestId]['headToHead'] += 3;
                    $rankings[$hostId]['headToHead']  += 0; // این خط می‌تواند حذف شود چون تغییری ایجاد نمی‌کند
                } else { // تساوی
                    $rankings[$hostId]['headToHead']  += 1;
                    $rankings[$guestId]['headToHead'] += 1;
                }

                // تفاضل گل رو در رو
                $rankings[$hostId]['headToHeadGoalDifference'] += $goalDifference;
                $rankings[$guestId]['headToHeadGoalDifference'] -= $goalDifference;
            }
        }
    }

    protected function getTopTeamsFromEachGroup($groupsRank, $count_of_each_group_goNext)
    {
        $topTeamsFromEachGroup = [];

        foreach ($groupsRank as $groupName => $rankings) {
            // اطمینان حاصل کنید که رتبه‌بندی‌ها بر اساس اولویت‌های مورد نظر مرتب شده‌اند
            // فرض می‌کنیم $rankings پیش از این بر اساس اولویت‌های مورد نظر مرتب‌سازی شده‌اند
            // گرفتن دو تیم اول از هر گروه
            $topTwoTeams = array_slice($rankings, 0, $count_of_each_group_goNext);

            // ذخیره دو تیم اول در آرایه با کلید نام گروه
            $topTeamsFromEachGroup[$groupName] = $topTwoTeams;
        }
        return $topTeamsFromEachGroup;
    }

    protected function getLoserTeamsFromEachGroup($groupsRank, $count_of_each_group_goNext)
    {
        $eliminatedTeamsFromEachGroup = [];

        foreach ($groupsRank as $groupName => $rankings) {
            // گرفتن تیم‌های حذف‌شده از هر گروه
            $eliminatedTeams = array_slice($rankings, $count_of_each_group_goNext);

            // ذخیره تیم‌های حذف‌شده در آرایه با کلید نام گروه
            $eliminatedTeamsFromEachGroup[$groupName] = $eliminatedTeams;
        }

        return $eliminatedTeamsFromEachGroup;
    }



    public function runRatingForGroupMatches($groups, string $priority)
    {
        $groupsRank = [];
        foreach ($groups as $group) {
            // استخراج بازی‌های هر گروه
            $groupMatches = $group->matches;
            // محاسبه و اجرای رتبه‌بندی برای هر گروه
            $rankings                       = $this->calculateGroupRankings($groupMatches, $priority);
            $groupsRank[$group->group_name] = $rankings;
        }
        return $groupsRank;
    }


}
