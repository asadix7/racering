<?php

namespace App\Services\Vip;

use App\Enums\CompetitionTypes;
use App\Models\Options;
use App\Models\User;
use http\Exception\InvalidArgumentException;

class CompetitionVIPFeatures
{
    protected bool $isVIP;
    public function __construct(
        protected User $user,
        protected Options $options,
    ) {
        $this->isVIP                        = $this->user->isVIP();
        $this->currentMonthCompetitionCount = null;
        $this->maxCompetitions              = null;
    }

    public function canGenerateDiscountCodeForCompetition(): bool
    {
        return $this->isVIP;
    }
    public function getTypes(): array
    {
        return $this->isVIP ? $this->options->getVipTypes() : $this->options->getRegularTypes();
    }


    public function getCommission(): float
    {
        return $this->isVIP ? $this->options->getVipCommission() : $this->options->getRegularCommission();
    }

    public function getCapacityForType(int $type): int
    {
        return match ($type) {
            CompetitionTypes::LEAGUE_ID      => $this->getLeagueCapacity(),
            CompetitionTypes::GROUP_ID       => $this->getGroupCapacity(),
            CompetitionTypes::ELIMINATION_ID => $this->getEliminationCapacity(),
            default                          => throw  new InvalidArgumentException("مقدار صحیحی برای نوع مسابقه نیست ")
        };
    }

    public function getEliminationCapacity(): int
    {
        return $this->isVIP ? $this->options->getMaxEliminationCapacity() : $this->options->getRegularCapacity();
    }

    public function getGroupCapacity(): int
    {
        return $this->isVIP ? $this->options->getMaxGroupCapacity() : $this->options->getRegularCapacity();
    }

    private function getLeagueCapacity(): int
    {
        return $this->isVIP ? $this->options->getMaxLeagueCapacity() : $this->options->getRegularCapacity();
    }

    public function getMaxTotalAwards(): float
    {
        return $this->isVIP ? $this->options->getMaxAwards() : $this->options->getRegularMaxAwards();
    }

    public function getMaxEntryPrice(): float
    {
        return $this->isVIP ? $this->options->getMaxEntryPrice() : $this->options->getRegularMaxEntryPrice();
    }

    public function allowSentSMSToParticipants(): bool
    {
        return $this->isVIP;
    }

    public function canCreateMoreCompetitions(): bool
    {
        $currentCount = $this->getUserMonthlyCompetitionCount();

        $maxCompetitions = $this->getMaxCompetitionsCanCreate();


        return $currentCount < $maxCompetitions;
    }
    public function getUserMonthlyCompetitionCount(): int
    {
        if ($this->currentMonthCompetitionCount === null) {
            $currentMonth                       = date('m');
            $year                               = date('Y');
            $this->currentMonthCompetitionCount = $this->user->competitions()
                ->whereMonth('created_at', $currentMonth)
                ->whereYear('created_at', $year)
                ->count();
        }
        return $this->currentMonthCompetitionCount;
    }

    public function getMaxCompetitionsCanCreate(): int
    {
        if ($this->maxCompetitions === null) {
            $this->maxCompetitions = $this->isVIP
                ? $this->options->getVipMaxMonthlyCompetitions()
                : $this->options->getRegularMaxMonthlyCompetitions();
        }
        return $this->maxCompetitions;
    }




}
