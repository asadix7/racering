<?php

namespace App\Competition;

use App\Services\AwardsManager;
use App\Services\IncomeService;
use App\Services\LocationManager;
use App\Services\PlatformManager;
use App\Services\RestrictionsManager;
use App\Services\RetryChancesManager;
use App\Services\Vip\VIPFeatures;
use App\Services\WinnerRulesManager;

class CompetitionDependencies
{
    protected AwardsManager $awardsManager;
    protected RetryChancesManager $retryChancesManager;
    protected LocationManager $locationManager;
    protected RestrictionsManager $restrictionsManager;
    protected PlatformManager $platformManager;
    protected WinnerRulesManager  $winnerRulesManager;

    protected Validator $validator;

    private GameOrganizer $gameOrganizer;

    private VIPFeatures $VIPFeatures;

    private IncomeService $incomeService;


    public function __construct(
        AwardsManager $awardsManager,
        RetryChancesManager $retryChancesManager,
        LocationManager $locationManager,
        RestrictionsManager $restrictionsManager,
        PlatformManager $platformManager,
        WinnerRulesManager $winnerRulesManager,
        Validator $validator,
        GameOrganizer $GameOrganizer,
        VIPFeatures $VIPFeatures,
        IncomeService $incomeService
    ) {
        $this->awardsManager       = $awardsManager;
        $this->retryChancesManager = $retryChancesManager;
        $this->locationManager     = $locationManager;
        $this->restrictionsManager = $restrictionsManager;
        $this->platformManager     = $platformManager;
        $this->winnerRulesManager  = $winnerRulesManager;
        $this->validator           = $validator;
        $this->gameOrganizer       = $GameOrganizer;
        $this->VIPFeatures         = $VIPFeatures;
        $this->incomeService         = $incomeService;
    }


    public function getPlatformManager(): PlatformManager
    {
        return $this->platformManager;
    }
    public function getRestrictionsManager(): RestrictionsManager
    {
        return $this->restrictionsManager;
    }
    public function getLocationManager(): LocationManager
    {
        return $this->locationManager;
    }
    public function getRetryChancesManager(): RetryChancesManager
    {
        return $this->retryChancesManager;
    }
    public function getAwardsManager(): AwardsManager
    {
        return $this->awardsManager;
    }
    public function getWinnerRulesManager(): WinnerRulesManager
    {
        return $this->winnerRulesManager;
    }
    public function getValidator(): Validator
    {
        return $this->validator;
    }
    public function getGameOrganizer(): GameOrganizer
    {
        return $this->gameOrganizer;
    }
    public function getVIPFeatures(): VIPFeatures
    {
        return $this->VIPFeatures;
    }
    public function getIncomeService(): IncomeService
    {
        return $this->incomeService ;
    }






}
