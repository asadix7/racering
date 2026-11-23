<?php

namespace App\Competition\Commands\User;

use App\Competition\Commands\DrawLeagueCompetitionCommand;
use App\Competition\Commands\MakeGroupsCompetitionCommand;
use App\Competition\Commands\SetResultCompetitionCommand;
use App\Competition\Commands\ShuffleCompetitionCommand;
use App\Competition\Commands\Traits\CompetitionCommandsTrait;
use App\Competition\CompetitionStrategyFactory;
use App\Competition\Interfaces\Command;
use App\Enums\ParticipantStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentStatuses;
use App\Events\Competition\WithdrawCompetition;
use App\Models\Competition\Competition;
use App\Models\Participant;
use App\Models\Traits\MatchModelTrait;
use App\Models\User;
use App\Models\WalletTransaction;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// ایمپورت Command از این فضای‌نام

class TournamentWithdrawalPolicyCommand implements Command
{
    use CompetitionCommandsTrait;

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

        if ($competition->isParticipantAllowRefund()) {
            DB::transaction(function () use ($competition, $participants) {
                $this->withDrawBeforeStart($competition, $participants);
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

    protected function withDrawBeforeStart($competition, $participants)
    {
        // Check before deleting the participant: foreign keys can delete their
        // matches along with them, hiding an already existing draw.
        $hadDraw = $competition->matches()->exists();

        $this->refundRegistrationFee($this->user, $competition);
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

    private function refundRegistrationFee(User $user, Competition $competition)
    {
        $orders = $competition->orders()->where('payed', '>', 0)
            ->where('status', '=', PaymentStatuses::CONFIRMED->value)
            ->where('user_id', '=', $user->id)->get();


        foreach ($orders as $order) {

            $payedAmount = $order->payed; // مبلغ پرداختی در این سفارش

            // 1. تغییر موجودی کیف پول کاربر
            $user->wallet += $payedAmount;
            $user->save();


            WalletTransaction::create([
                'data' => json_encode(["walletBalance"=>$user->wallet]),
                'user_id' => $user->id,
                'amount' => $payedAmount,
                'description' => 'بازگشت وجه ثبت‌نام مسابقه',
                'type' => WalletTransaction::CREDIT, // افزودن به کیف پول
                'transactionable_id' => $order->id,
                'transactionable_type' => morphName($order),
            ]);


            $order->status = PaymentStatuses::REFUNDED->value;
            $order->save();
        }


    }



    private function getParticipantData(Competition $competition)
    {
        $participants = $competition->participants
            ->where('competition_id', $competition->id)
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
