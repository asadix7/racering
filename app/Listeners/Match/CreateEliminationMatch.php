<?php

namespace App\Listeners\Match;

use App\Competition\Commands\ShuffleCompetitionCommand;
use App\Competition\CompetitionStrategyFactory;
use App\Events\CreateEliminationMatches;
use App\Models\Competition\Competition;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;

class CreateEliminationMatch
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct( )
    {

    }

    /**
     * Handle the event.
     *
     * @param  \App\Events\Competition\CompetitionSaved  $event
     * @return void
     */
    public function handle(CreateEliminationMatches $event)
    {
        //Create Match

        /** @var Competition $competition */

        $participants = $event->participants;
        $competition = $event->competition;

        $this->invokeActions($competition, $participants);

    }

    private function invokeActions(Competition $competition, array $participants)
    {
        $StepS = $competition->step;
        $competitionType  = $competition->WhatTypeOfMatchingIs();


        switch ($competitionType) {
            case CompetitionStrategyFactory::EliminationMatches:
                $this->createEliminationBracket($competition, $participants);
                break;
        }
    }
    private function createEliminationBracket(Competition $competition, array $participants)
    {
        /** @var Participant $participant */
        /** @var Competition $competition */

        // 1. دریافت بازیکنان ثبت‌نام‌شده
      //  $participants = $participants->pluck('id')->toArray();

        // 2. ایجاد موقعیت‌های براکت و محاسبه Bye
        $slots = $this->getByesNeeded($participants);

        // 3. شافل و گروه‌بندی بازیکنان
        $groups = $this->shuffleAndGroup($slots);

        // 4. حذف مسابقات قبلی در گام 1
        if ($competition->currentStep($competition) == 1) {
            $competition->matches()->where('step', 1)->delete();
        }
        // 5. ایجاد مسابقات
        $this->createMatches($groups, $competition);

    }
    private function getByesNeeded($participants)
    {
        /** @var Competition $competition */
        /** @var participant $participants */

        $participantsCount = count($participants);

        // 2. محاسبه تعداد موقعیت‌ها و Bye
        $nextPowerOfTwo = pow(2, ceil(log($participantsCount, 2)));
        $totalSlots = $nextPowerOfTwo;
        $byesNeeded = $nextPowerOfTwo - $participantsCount;


        $slots = $participants; // شروع آرایه با بازیکنان موجود
        if ($byesNeeded > 0) {
            $slots = array_merge($slots, array_fill(0, $byesNeeded, "Bye"));
        }


        return $slots ;


        // 3. ایجاد موقعیت‌های براکت (بازیکنان + Bye)
   /*     $slots = array_fill(0, $totalSlots, null);
        $playerIndex = 0;

        for ($i = 0; $i < $totalSlots; $i++) {
            if ($i % 2 == 0 || $byesNeeded > 0) {
                if ($playerIndex < $participantsCount) {
                    $slots[$i] = $participants[$playerIndex++];
                } else {
                    $slots[$i] = 'Bye';
                    $byesNeeded--;
                }
            }
        }

        return $slots ;*/

    }
    private function shuffleAndGroup(array $slots): array
    {

        $data = collect($slots);

        // جدا کردن بازیکنان و Byeها
        $players = $data->filter(function ($item) {
            return $item !== "Bye";
        })->values();

        $byes = $data->filter(function ($item) {
            return $item === "Bye";
        })->values();



        // شافل کردن بازیکنان
        $players = $players->shuffle();

        $groups = collect();

        // 1. ابتدا تخصیص Bye ها به بازیکنان (هر گروه حداکثر یک Bye)
        while ($byes->isNotEmpty() && $players->isNotEmpty()) {
            $group = [];
            $group[] = $players->shift(); // بازیکن به عنوان میزبان
            $group[] = $byes->shift();    // تخصیص یک Bye به گروه
            $groups->push($group);
        }

        // 2. تخصیص بازیکنان باقی‌مانده به صورت دو نفره
        while ($players->isNotEmpty()) {
            $group = [];
            $group[] = $players->shift(); // بازیکن اول
            if ($players->isNotEmpty()) {
                $group[] = $players->shift(); // بازیکن دوم
            }
            $groups->push($group);
        }

        // 3. بررسی نهایی برای جلوگیری از گروه‌های دو Bye
        $finalGroups = collect();
        foreach ($groups as $group) {
            if (count($group) === 2 && $group[0] === 'Bye' && $group[1] === 'Bye') {
                // اگر گروه فقط از دو Bye تشکیل شده باشد
                $finalGroups->push([$group[0]]); // یکی از Byeها حذف می‌شود
                $byes->push($group[1]); // Bye دوم به انتهای لیست برمی‌گردد
            } else {
                $finalGroups->push($group);
            }
        }

        return $finalGroups->toArray();
    }

    private function reShuffleAndGroup(array $groups, Competition $competition){

        $slots = collect($groups) //  Collection
        ->flatten() // مسطح کردن آرایه دو بعدی
        ->reject(function ($value) {
            return $value == 'Bye'; // حذف مقادیر Bye
        })
            ->values() // بازنشانی کلیدهای آرایه
            ->toArray(); // تبدیل به آرایه

        $groups = $this->shuffleAndGroup($slots);

        $this->createMatches($groups,$competition);


    }
    private function createMatches(array $groups, Competition $competition)
    {
        $matchData = [];
        $baseTime = now();

        foreach ($groups as $index => $group) {

            $host_id = ($group[0] == 'Bye') ? null : $group[0];
            $guest_id =isset($group[1]) && $group[1] != 'Bye' ? $group[1] : null;

            if (is_null($host_id) && is_null($guest_id)) {
                // 1. تلاش برای دوباره گروه‌بندی
                $this->reShuffleAndGroup($groups, $competition);
                return;
            }


            $matchData[] = [
                'id'             => Str::uuid()->toString(), // تولید UUID برای id
                'competition_id' => $competition->id,
                'step'           => 1,
//                'bracket'        => 'winners',
//                'bracket_round'  => 1,
                'host_id'        => $host_id, // تبدیل Bye به null
                'guest_id'       => $guest_id, // تبدیل Bye به null
                'is_final'       => count($groups) === 1 && $host_id !== null && $guest_id !== null,
                "created_at"     =>  $baseTime->copy()->addSeconds($index),
                "updated_at"     =>  $baseTime,
            ];
        }

        $competition->matches()->insert($matchData);

        // Complete the bracket before resolving byes. Resolving first can
        // leave an empty match behind and the later first-step repair may
        // move players out of an already resolved match.
        $competition->fixNullMatches();
        $competition->autoResolveByes();
        //dd($groups,$matchData);

       // $this->fixNullMatches($competition);
    }




    private function CreateEliminationMatchForThisParticipantOld($competition, $participant)
    {
        /** @var Competition $competition */

        // dd($competition->matches(),"test");

        $match = $competition->matches()->whereNull('host_id')->orWhereNull('guest_id')->first();
        if (!is_null($match)) {
            if (!$match->has_host()) {
                $match->host_id = $participant->id;
            } else {
                $match->guest_id = $participant->id;
            }
        } else {
            $match = $competition->matches()->create([
                'step'    => 1,
                'host_id' => $participant->id,
            ]);
        }
        $match->save();

        //First Placement
        $participant->placement = $participant->competition()->withCount('participants')->first()->participants_count;
        $participant->save();
    }






}
