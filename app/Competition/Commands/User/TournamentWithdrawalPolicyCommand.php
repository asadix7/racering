<?php

namespace App\Competition\Commands\User;

use App\Competition\Commands\DrawLeagueCompetitionCommand;
use App\Competition\Commands\MakeGroupsCompetitionCommand;
use App\Competition\Commands\SetResultCompetitionCommand;
use App\Competition\Commands\ShuffleCompetitionCommand;
use App\Competition\Commands\Traits\CompetitionCommandsTrait;
use App\Competition\CompetitionStrategyFactory;
use App\Competition\Interfaces\Command;
use App\Competition\Traits\CancellationAssets;
use App\Services\Order\OrderRefundService;
use App\Enums\ParticipantStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentStatuses;
use App\Events\Competition\WithdrawCompetition;
use App\Models\Competition\Competition;
use App\Models\Participant;
use App\Models\Traits\MatchModelTrait;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// ایمپورت Command از این فضای‌نام

class TournamentWithdrawalPolicyCommand implements Command
{
    use CompetitionCommandsTrait;
    use CancellationAssets;

    protected User $user;
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
        $this->user    = auth()->user();
    }

    public function execute($competition)
    {
        /** @var Competition $competition */
        $this->validator($competition);
        $participants = $this->getParticipantData($competition);
        // Share of the user's active slots being withdrawn (all of them when no count was requested)
        $activeCount  = $participants->count();
        $participants = $this->selectParticipantsToWithdraw($participants);
        $isPartial    = $participants->count() < $activeCount;

        if ($competition->isParticipantAllowRefund()) {
            DB::transaction(function () use ($competition, $participants, $activeCount, $isPartial) {
                $this->withDrawBeforeStart($competition, $participants, $activeCount, $isPartial);
            });
        } elseif (!$competition->matches()->exists()) {
            // Inside the no-refund window but nothing is drawn yet: there is no match to forfeit,
            // so free the slots (otherwise they stay in the participant list and capacity).
            DB::transaction(function () use ($participants) {
                $this->cancelParticipant($participants);
            });
        } else {
            DB::transaction(function () use ($competition, $participants) {
                $this->withDrawlAfterStart($competition, $participants);
            });
        }

        $this->invokeEvent($competition, $this->user);


        return  true;
    }


    private function validator(Competition $competition)
    {
        if ($competition->isEnd()) {
            throw new Exception("مسابقه تمام شده است ");
        }
    }

    protected function withDrawBeforeStart($competition, $participants, int $activeCount = 1, bool $isPartial = false)
    {
        // Check before deleting the participant: foreign keys can delete their
        // matches along with them, hiding an already existing draw.
        $hadDraw = $competition->matches()->exists();

        $this->refundRegistrationFee($this->user, $competition, $participants->count(), $activeCount, $isPartial);
        $this->cancelParticipant($participants);
        $this->ManageShuffleCompetition($competition, $hadDraw);
    }



    private function cancelParticipant($participants)
    {
        /** @var Participant $participant */
        foreach ($participants as $participant) {
            $participant->delete();
        }
    }

    private function changeStatusOfParticipant($participants)
    {
        /** @var Participant $participant */
        foreach ($participants as $participant) {
            $participant->status = ParticipantStatus::CANCELED; // وضعیت انصراف
            $participant->save();
        }
    }


    private function ManageShuffleCompetition(Competition $competition, bool $hadDraw)
    {
        if ($hadDraw && $competition->canShuffle()) {
            switch ($competition->type) {
                case CompetitionStrategyFactory::LEAGUE_TYPE_NUMBER:
                    $ShuffleCompetitionCommand = app()->make(DrawLeagueCompetitionCommand::class);
                    /** @var DrawLeagueCompetitionCommand $ShuffleCompetitionCommand */
                    $ShuffleCompetitionCommand->invokeDrawing($competition);

                    break;
                case CompetitionStrategyFactory::GROUP_TYPE_NUMBER:
                    $ShuffleCompetitionCommand = app()->make(MakeGroupsCompetitionCommand::class);
                    /** @var MakeGroupsCompetitionCommand $ShuffleCompetitionCommand */
                    $ShuffleCompetitionCommand->invokeGrouping($competition);

                    break;
                default:
                    $ShuffleCompetitionCommand = app()->make(ShuffleCompetitionCommand::class);
                    /** @var ShuffleCompetitionCommand $ShuffleCompetitionCommand */
                    $ShuffleCompetitionCommand->invokeShuffleAction($competition);
            }
        }
    }

    private function refundRegistrationFee(User $user, Competition $competition, int $withdrawCount = 1, int $activeCount = 1, bool $isPartial = false)
    {
        $refunds = app(OrderRefundService::class);

        $orders = $competition->orders()
            ->where('status', '=', PaymentStatuses::CONFIRMED->value)
            ->where('user_id', '=', $user->id)
            ->lockForUpdate()
            ->get();

        // Partial withdrawal: refund the withdrawn slots' proportional share of what was paid,
        // taken from the newest orders first.
        $remainingToRefund = null;
        if ($isPartial) {
            $total             = $orders->sum(fn ($order) => $refunds->refundable($order));
            $remainingToRefund = (int) floor($total * $withdrawCount / max($activeCount, 1));
            $orders            = $orders->sortByDesc('created_at');
        }

        $released = 0;
        foreach ($orders as $order) {
            if ($isPartial && $remainingToRefund <= 0) {
                break;
            }

            $amount = $isPartial ? min($refunds->refundable($order), $remainingToRefund) : null;
            $released += $refunds->refund($order, 'بازگشت وجه ثبت‌نام مسابقه', $amount);
            $remainingToRefund -= (int) $amount;
        }

        if ($released > 0 && ($creator = $competition->creator())) {
            $this->releaseEntranceFreeze($competition, $creator, $released);
        }
    }



    /**
     * Narrow the user's active slots to the number requested through ?count=N
     * (newest slots first). Missing/invalid/too-large values withdraw all slots.
     */
    private function selectParticipantsToWithdraw($participants)
    {
        $count = (int) $this->request->query('count', 0);

        if ($count < 1 || $count >= $participants->count()) {
            return $participants;
        }

        return $participants->sortByDesc('quota')->take($count)->values();
    }

    private function getParticipantData(Competition $competition)
    {
        $participants = $competition->participants
            ->where('competition_id', $competition->id)
            ->where('participant_type', $this->user->getMorphClass())
            ->where('participant_id', $this->user->id)
            ->where('status', '!=', ParticipantStatus::CANCELED);

        if ($participants->count() <= 0) {
            throw new Exception("شما در این مسابقه شرکت نکرده‌اید یا قبلاً از آن انصراف داده‌اید.");
        }

        return $participants;
    }



    private function withDrawlAfterStart(Competition $competition, $participants)
    {
        // یافتن تمام مسابقات مرتبط با این شرکت‌کننده
        $this->handleAutomaticLoss($competition, $participants);

        $this->changeStatusOfParticipant($participants);
    }

    private function handleAutomaticLoss(Competition $competition, $participants)
    {
        /** @var SetResultCompetitionCommand $SetResultCompetitionCommand */
        $SetResultCompetitionCommand = app()->make(SetResultCompetitionCommand::class);

        /** @var Participant $participant */
        foreach ($participants as $participant) {
            $matches = $participant->matches()->whereNull("end_at")->get();
            if ($matches->count() > 0) {
                // اگر شرکت‌کننده در مسابقه میزبان بوده، نتیجه اش را ثبت کنید
                /** @var MatchModelTrait $match */
                foreach ($matches as $match) {
                    if ($match->host_id === $participant->id) {
                        $winner      = 'guest';
                        $host_score  = 0;
                        $guest_score = 3;
                    } else {
                        $winner      = 'host';
                        $host_score  = 3;
                        $guest_score = 0; // شما می‌توانید نتیجه دلخواه خود را انتخاب کنید
                    }
                    $SetResultCompetitionCommand->invokeSetResult($competition, $match, true, $winner, $host_score, $guest_score);
                }
            }
        }
    }


    private function invokeEvent(Competition $competition, $user)
    {
        WithdrawCompetition::dispatch($competition, $user);
    }
}
