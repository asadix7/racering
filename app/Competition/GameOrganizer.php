<?php

namespace App\Competition;

use Exception;

class GameOrganizer
{
    public $alphabet = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];

    public function organizeForElimination($data)
    {
        // منطق چیدمان برای حذفی
    }

    public function organizeForLeague($data)
    {
        // منطق چیدمان برای لیگ
    }

    public function makeGroupsForGroupCompetition($competition, $conditions, $participantsData)
    {
        return $this->groupingParticipants($competition, $conditions, $participantsData);
    }




    public function makeMatchesForGroupingCompetition(array $groupsData, $isHomeAndAway = false)
    {
        return $this->createGroupMatches($groupsData, $isHomeAndAway = false);
    }


    private function groupingParticipants($competition, $conditions, $participantsData)
    {

        $participantsData = $participantsData->toArray();
        // Shuffle participants randomly
        shuffle($participantsData);
        // 1. Calculate total number of participants
        $totalParticipants = count($participantsData);
        // 2. Calculate total number of groups needed
        $totalGroups = $conditions->count_of_group;
        // 3. Check if total participants is less than minimum required for one group
        if ($totalParticipants < ($conditions->count_of_each_group_goNext * $totalGroups)) {
            throw  new Exception("تعداد شرکت کنندگان به حد نصاب نرسیده است  ");
        }

        // 4. Assign participants to groups
        if ($competition->elimination_mode == 'double'){
            $groups['Winners'] = $participantsData;
            $groups['Losers'] = [];
        return array_filter($groups);
        }
        $groups                  = [];
        $currentParticipantIndex = 0;
        for ($i = 0; $i < $totalGroups; $i++) {
            // Determine number of participants for this group
            $participantsPerGroup = $conditions->count_of_each_group_members;

            // If it's the last group, distribute remaining participants equally
            if ($i == $totalGroups - 1) {
                $participantsPerGroup = ceil(($totalParticipants - $currentParticipantIndex) / ($totalGroups - $i));
            }
            $group_name = $this->alphabet[$i];

            // Assign participants to this group
            $groups[$group_name] = array_slice($participantsData, $currentParticipantIndex, $participantsPerGroup);
            $currentParticipantIndex += $participantsPerGroup;
        }

        return array_filter($groups);
    }

    private function createGroupMatches($groups, $isHomeAndAway)
    {
        $groupMatches = [];

        foreach ($groups as $groupIndex => $group) {
            $groupMatches[$groupIndex] = [];

            $groupParticipants = count($group);
            if (array_key_exists('Winners',$groups)){
                for ($i = 0; $i < $groupParticipants; $i++)
                {
                    for ($j = $i + 1; $j < $groupParticipants; $j++)
                    {
                        $match = [
                            'host_id' => $group[$i]['id'],
                            'guest_id' => $group[$j]['id'],
                        ];

                        if ($isHomeAndAway)
                        {
                            $groupMatches[$groupIndex][] = $match;
                            $groupMatches[$groupIndex][] = [
                                'host_id' => $group[$j]['id'],
                                'guest_id' => $group[$i]['id'],
                            ];
                        } else
                        {
                            $groupMatches[$groupIndex][] = $match;
                        }
                    }
                }

            }
            else
            {
                for ($i = 0; $i < $groupParticipants; $i++)
                {
                    for ($j = $i + 1; $j < $groupParticipants; $j++)
                    {
                        $match = [
                            'host_id' => $group[$i]['id'],
                            'guest_id' => $group[$j]['id'],
                        ];

                        if ($isHomeAndAway)
                        {
                            $groupMatches[$groupIndex][] = $match;
                            $groupMatches[$groupIndex][] = [
                                'host_id' => $group[$j]['id'],
                                'guest_id' => $group[$i]['id'],
                            ];
                        } else
                        {
                            $groupMatches[$groupIndex][] = $match;
                        }
                    }
                }
            }
        }

        return $groupMatches;
    }
}
