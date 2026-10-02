<?php

namespace App\Services\Vip;
use App\Models\User;
use Illuminate\Http\Request;


class VIPService
{
    public function __construct(
        protected VIPFeatures $VIPFeatures,
    ) {
    }

    public function isVIP(User $user){
        return $user->isVIP() ;
    }


    public function getVIPFeatures(): VIPFeatures
    {
        return $this->VIPFeatures;
    }

    public function getAvailableTypes(): array
    {
        return $this->VIPFeatures->getTypes();
    }

    public function getCompetitionCapacity(int $tournamentType): int
    {
        return $this->VIPFeatures->getCapacityForType($tournamentType);
    }
    public function getMaxTotalAwards(): float
    {
        return $this->VIPFeatures->getMaxTotalAwards();
    }

    public function getMaxEntryPrice(): float
    {
        return $this->VIPFeatures->getMaxEntryPrice();
    }

    public function allowSentSMSToParticipants(): bool
    {
        return $this->VIPFeatures->allowSentSMSToParticipants();
    }

    public function canCreateMoreCompetitions(): bool
    {
        return $this->VIPFeatures->canCreateMoreCompetitions();
    }
    public function getMaxCompetitionsCanCreate(): int
    {
        return $this->VIPFeatures->getMaxCompetitionsCanCreate();
    }


    public function getSiteCommissionForCreateCompetition(): int
    {
        return $this->VIPFeatures->getCompetitionFeatures()->getCommission();
    }





}
