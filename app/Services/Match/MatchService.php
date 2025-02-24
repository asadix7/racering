<?php

namespace App\Services\Match;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Models\Competition\Competition;
use App\Models\User;

class MatchService
{
    use CompetitionMatchesTrait;

    public function __construct(
        private MatchFilter $matchFilter,
        private ButtonRenderer $buttonRenderer
    ) {
    }


    public function setActiveModel($request, $user)
    {
        $ListType = (int)$request->get('type', 1);

        $matchesCollection = $this->getUserMatches($ListType, $user);

        $this->matchFilter->setUser($user);

        // Search Filter
        if ($request->has('s') && !empty($request->get('s'))) {
            $matchesCollection = $this->matchFilter->applySearchFilter($matchesCollection, trim($request->get('s')));
        }

        // Status Filter
        $matchesCollection = $this->matchFilter->applyStatusFilter($matchesCollection, $request);

        // Match ID Filter
        $matchesCollection = $this->matchFilter->applyMatchIdFilter($matchesCollection, $request);

        if ($request->get('matchId', 0) && $matchesCollection->count() <= 0) {
            $activeModel       = $this->ListOfAllMatches($ListType);
            $matchesCollection = $this->matchFilter->applyMatchIdFilter($activeModel, $request);
            $matchesCollection = $this->matchFilter->applyOwnerIdFilter($matchesCollection, $user->id);
        }



        return $matchesCollection;
    }

    private function getUserMatches($ListType, $user)
    {
        return isAdmin()
            ? $this->getAllMatches($ListType)
            : $this->userMatches($ListType, $user);
    }
    private function getAllMatches($type)
    {
        $type    = $type == 0 ? 1 : $type;
        $matches = $this->ListOfAllMatches($type);
        if (empty($matches)) {
            throw new \Exception("مسابقه‌ای یافت نشد");
        }
        return $matches;
    }
    private function userMatches($type, User $user)
    {
        $participantIds = $user->participations()->pluck('id');
        $type           = $type == 0 ? 1 : $type;
        $matches        = $this->ListOfMatchesWithParticipationIds($type, $participantIds);
        if (empty($matches)) {
            throw new \Exception("مسابقه‌ای یافت نشد");
        }
        return $matches;
    }

    public function renderSetMatchTimeBtn($match, Competition $competition, string $endTime, User $user): string
    {
        return  $this->buttonRenderer->renderSetMatchTimeBtn($match, $competition, $endTime, $user);
    }
    public function renderSetResultBtn($match, Competition $competition, string $endTime, User $user): string
    {
        return  $this->buttonRenderer->renderSetResultBtn($match, $competition, $endTime, $user);
    }

    public function renderComplaintBtn($match, Competition $competition): string
    {
        return  $this->buttonRenderer->renderComplaintBtn($match, $competition);
    }
}
