<?php

namespace App\Services\Vip;

use App\Exceptions\UserNotLoggedInException;
use App\Models\Options;
use Illuminate\Support\Facades\Auth;

class VIPFeatures
{
    protected CompetitionVIPFeatures $competitionFeatures;

    public function __construct(
        protected Options $options,

    ) {
    }

    public function initializeCompetitionFeatures(): void
    {
        $user = Auth::user();
        if ($user) {
            $this->competitionFeatures = new CompetitionVIPFeatures($user, $this->options);
        } else {
            throw new UserNotLoggedInException('User must be logged in to use VIP features');
        }
    }
    public function getCompetitionFeatures(): CompetitionVIPFeatures
    {
        $this->initializeCompetitionFeatures();

        return $this->competitionFeatures;
    }



    public function getTypes(): array
    {
        return  $this->getCompetitionFeatures()->getTypes();
    }

    public function getCapacityForType(int $tournamentType): int
    {
        return  $this->getCompetitionFeatures()->getCapacityForType($tournamentType);
    }

    public function getMaxTotalAwards(): float
    {
        return  $this->getCompetitionFeatures()->getMaxTotalAwards();
    }

    public function getMaxEntryPrice(): float
    {
        return  $this->getCompetitionFeatures()->getMaxEntryPrice();
    }

    public function allowSentSMSToParticipants(): bool
    {
        return  $this->getCompetitionFeatures()->allowSentSMSToParticipants();
    }

    public function canCreateMoreCompetitions(): bool
    {
        return $this->getCompetitionFeatures()->canCreateMoreCompetitions();
    }
    public function getMaxCompetitionsCanCreate(): int
    {
        return $this->getCompetitionFeatures()->getMaxCompetitionsCanCreate();
    }





    public function createCompetitionDiscount(): int
    {
    }




}
