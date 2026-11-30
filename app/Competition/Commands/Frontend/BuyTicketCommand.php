<?php

namespace App\Competition\Commands\Frontend;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\Interfaces\Command;
use App\Http\Controllers\api\WalletController;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Services\Competition\TicketPurchaseGuard;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BuyTicketCommand implements Command
{
    use CompetitionMatchesTrait;

    public const LOG_PER_PAGE = 15;

    protected ?User $user;
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * @param  Competition $competition
     * @return array
     */
    public function execute($competition)
    {
        $this->user = Auth::user();

        if (empty($this->user)) {
            throw new Exception("لطفا به حساب کاربری خود وارد شوید یا ثبت‌نام کنید");
        }

        // Eligibility and price. WalletController::pay() runs it again inside the payment transaction.
        app(TicketPurchaseGuard::class)->prepare($this->request, $competition, $this->user);

        $this->saveRegistrationProfile($competition);

        /** @var WalletController $payment */
        $payment = app()->make(WalletController::class);

        // pass request to api/WalletController::pay() method for Gateway
        return $payment->pay($this->request);
    }

    private function saveRegistrationProfile(Competition $competition): void
    {
        $displayName = trim((string) $this->request->displayName);
        $currentName = $this->user->displayName;
        if ($displayName !== '' && (!filled($currentName) || $currentName == 'کاربرمهمان')) {
            $this->user->update(['displayName' => $displayName]);
        }

        $id = trim((string) $this->request->platformId);
        if ($id === '') {
            return;
        }

        foreach ($competition->consoles()->get()->pluck('id') as $console_id) {
            if (!$this->user->profileGames()->where('console_id', $console_id)->exists()) {
                $this->user->profileGames()->create(['console_id' => $console_id, 'account_name' => $id]);
            }
        }
        $this->user->unsetRelation('profileGames');
    }
}
