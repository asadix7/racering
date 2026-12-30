<?php

namespace App\Competition\abstracts;

use App\Competition\CompetitionDependencies;
use App\Competition\Interfaces\CompetitionStrategy;
use App\Competition\Traits\CancellationAssets;
use App\Competition\Traits\CompetitionDependencyGetters;
use App\Competition\Traits\CompetitionRequestCollection;
use App\Competition\Traits\CompetitionStore;
use App\Competition\Traits\CompetitionUpdate;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Models\WalletTransaction;
use Exception;
use Illuminate\Database\Eloquent\Collection;

abstract class BaseCompetitionStrategy implements CompetitionStrategy
{
    // Traits that include common methods for competition processing.
    use CompetitionStore;
    use CompetitionUpdate;
    use CompetitionDependencyGetters;
    use CompetitionRequestCollection;
    use CancellationAssets;

    protected Competition  $createdCompetition;
    private array $data;

    protected CompetitionDependencies $dependencies;


    public function __construct(CompetitionDependencies $dependencies)
    {
        $this->dependencies = $dependencies;
    }


    public function getDependencies(): CompetitionDependencies
    {
        return $this->dependencies;
    }

    public function getCreateCompetition()
    {
        return $this->createdCompetition;
    }
    public function setCreateCompetition(Competition $competition)
    {
        $this->createdCompetition = $competition;
    }
    private function createCompetition(array $data, User $user): Competition
    {
        $competitionCollect = $this->generateCompetitionCollection($data, $user);

        if (!$competition = $user->competitions()->create($competitionCollect->toArray())) {
            throw new Exception('مشکلی در ایجاد مسابقه رخ داد');
        }

        $this->setCreateCompetition($competition);

        return $competition;
    }

    protected function setAdditionalData($user): void
    {
        $this->handleRules();
        $this->handleRestrictions();
        $this->handleRetryChances();



        if ($this->createdCompetition->isDraft()) {
            $this->handleDraftCompetition($user);
        }
        elseif ($this->createdCompetition->is_team) {
            // Team publication uses dedicated prize escrow, never legacy holds.
            $this->handleLocation();
            $this->addAwardsToCompetition($this->createdCompetition, $this->fetchAwardsFromRequest($this->data));
            if ($this->createdCompetition->totalPrizesAmount() > 0) {
                app(\App\Services\Competition\TeamCompetitionAwardFunding::class)->fund($user, $this->createdCompetition);
            }
        } else {
            $this->handlePublishedCompetition($user);
        }

    }
    protected function handleDraftCompetition($user)
    {
        $this->handleLocation();
        $this->addAwardsToCompetition($this->createdCompetition, $this->fetchAwardsFromRequest($this->data));
    }

    protected function handlePublishedCompetition($user)
    {
        $creator = $this->createdCompetition->creator();


        $this->handleAwards($creator);
        $this->handleFreezePriceCancellation($creator);
        $this->handleLocation();
    }



    private function handleRules(): void
    {
        if (isset($this->data['rules'])) {
            $this->addRulesTextToCompetition($this->createdCompetition, $this->data);
        }
    }
    private function handleAwards(User $creator): void
    {
        if ($this->createdCompetition->canChangeAwards()) {
            $this->addAwardsToCompetition($this->createdCompetition, $this->fetchAwardsFromRequest($this->data));
            $this->DecreaseAndFreezePrize($this->createdCompetition, $this->data, $creator);
        }
    }
    private function handleFreezePriceCancellation($creator): void
    {
        $this->decreaseAndFreezePriceForCancellation(
            $this->createdCompetition,$creator,$this->getCancellationSiteCommission());
    }
    private function handleRestrictions(): void
    {
        $this->addRestrictionsToCompetition($this->createdCompetition, $this->data);
    }
    private function handleRetryChances(): void
    {
        $this->addRetryChancesToCompetition($this->createdCompetition, $this->data);
    }
    private function handleLocation(): void
    {
        $this->addLocationToCompetition($this->createdCompetition, $this->data);
    }

    private function handleSiteCommission(): void
    {
        if (!$this->createdCompetition->isDraft()) {
            if ($this->createdCompetition->is_team) {
                $this->chargeTeamCreationCommission($this->createdCompetition);
                return;
            }
            $this->siteCommissionProcess($this->createdCompetition);
        }
    }


    private function chargeTeamCreationCommission(Competition $competition): void
    {
        $amount = $competition->getCapacity() * app(\App\Services\CompetitionService::class)->getSiteCommissionForCreateCompetition();
        if (!is_int($amount) || $amount < 0 || $amount > 9_999_999_999_999) {
            throw \Illuminate\Validation\ValidationException::withMessages(['wallet' => 'کارمزد ایجاد معتبر نیست.']);
        }
        $creator = User::query()->lockForUpdate()->findOrFail($competition->user_id);
        if ($amount > 0) {
            if (User::query()->whereKey($creator->id)->where('wallet', '>=', $amount)->decrement('wallet', $amount) !== 1) {
                throw \Illuminate\Validation\ValidationException::withMessages(['wallet' => 'موجودی برای کارمزد ایجاد کافی نیست.']);
            }
            $creator->refresh();
            WalletTransaction::create([
                'user_id' => $creator->id, 'amount' => $amount, 'type' => WalletTransaction::DEBIT,
                'description' => 'کسر کمیسیون سایت برای ایجاد یا ویرایش مسابقه',
                'transactionable_id' => $competition->id, 'transactionable_type' => morphName($competition),
                'data' => json_encode(['walletBalance' => $creator->wallet], JSON_THROW_ON_ERROR),
            ]);
        }
        $this->dependencies->getIncomeService()->setIncomeFromCommissionOFCompetition($competition, $amount);
    }

    public function storeProcess(array $data, User $user): void
    {
        

        $this->data = $data;

        $competition = $this->createCompetition($data, $user);


        //Base actions
        $this->setAdditionalData($user);



        $this->addPlatformsToCompetition($this->createdCompetition, $this->data);

        $this->handleSiteCommission();

        //Strategy actions
        $this->postStoreActions($competition, $data, $user);


    }
    public function updateProcess(Competition $competition, array $data, User $user)
    {
        if ($competition->is_team) {
            throw new \Exception('پیش‌نویس تیمی را از فرم ایجاد مسابقه ویرایش کنید.');
        }
        unset($data['is_team'], $data['team_starter_count'], $data['team_reserve_count'], $data['team_refund_percentage']);
        //when user want update the setting dont have allow to change Online Status (But admin can)
        if($competition->is_online==0 && !isAdmin()){
            $data["forChangeOnline"] =$competition->is_online;
        }

        $this->data = $data;


        $competitionCollect = $this->generateCompetitionCollection($data, $user);

        if (!$competition->canChangeAwards()) {
            $competitionCollect->forget("prizes");
        }
        $competitionCollect->forget("forChangeOnline");
        $competitionCollect->forget("slug");
        $competitionCollect->forget("country_id");
        $competitionCollect->forget("is_team");
        if (!isAdmin()) {
            $competitionCollect->forget("game_id"); // only site admins can change the game
        }


        if (isAdmin()) {
            if ($data['slug'] ?? '') {
                $competitionCollect['slug'] = $data['slug'];
            }
        }


        if (!$competition->update($competitionCollect->toArray())) {
            throw new Exception('مشکلی در بروزرسانی مسابقه رخ داد');
        }

        $this->setCreateCompetition($competition);


        $this->addPlatformsToCompetition($this->createdCompetition, $this->data);


        //Base actions
        $this->setAdditionalData($user);

        $this->handleSiteCommission();


        //Strategy actions
        $this->postUpdateActions($competition, $data, $user);

    }

    /** update only the awards of a competition (used by competition admins with the entry_prizes permission) */
    public function updateAwardsProcess(Competition $competition, array $data, User $creator): void
    {
        if ($competition->is_team) {
            throw new \Exception('ویرایش جوایز مسابقه تیمی منتشرشده مجاز نیست.');
        }
        $this->data = $data;
        $this->setCreateCompetition($competition);
        $this->handleAwards($creator);
    }

    private function generateCompetitionCollection(array $data, User $user)
    {
        $retryChances = $this->fetchRetryChancesRequest($data);
        return $this->generateStoreCompetitionCollection($data, $user, $retryChances);

    }



    /**
     * Returns [participant_id => rank_position (1-based)] for the podium.
     * Strategies that have a proper dynamic ranking override this.
     */
    public function getRankedParticipantIds(Competition $competition): array
    {
        return $competition->participants()
            ->whereNotNull('placement')
            ->orderBy('placement', 'asc')
            ->pluck('placement', 'id')
            ->toArray();
    }

    public function renderBaseRankingTabView(Competition $competition, Collection $matches, $params = []){

        $participants = $competition->participants()
            ->orderBy('placement', 'ASC')
            ->get()
            ->sort(function ($first, $second) {
                $pointsComparison = $second->score() <=> $first->score();

                if ($pointsComparison !== 0) {
                    return $pointsComparison;
                }

                return ($first->placement ?? PHP_INT_MAX) <=> ($second->placement ?? PHP_INT_MAX);
            })
            ->values();

        // Returning the HTML content for the elimination matches view.
        return   view('frontend.layouts.Competition.EliminationInfo.RankingTab', [
            'competition'  => $competition,
            'participants' => $participants,
        ])->render();
    }



}
