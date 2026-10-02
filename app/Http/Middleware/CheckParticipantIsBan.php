<?php

namespace App\Http\Middleware;

use App\Models\Competition\Competition;
use App\Rules\CheckBanUser;
use Closure;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CheckParticipantIsBan
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // بررسی وضعیت کاربر لاگین کرده
        if (Auth::check()) {
            try {
                $user = Auth::user();


                $competitionId = $this->fetchCompetitionID($request);

                $competition = $this->getCompetition($competitionId);


                // بررسی محدودیت‌های مسابقه
                $restrictionsChecker = new CheckBanUser($competition);


                $hasAccess = $restrictionsChecker->passes('attribute', $user);


                if (!$hasAccess) {
                    if ($request->expectsJson()) {
                        // در صورت درخواست AJAX، پاسخ JSON ارسال شود
                        return response()->json([
                            'ok'  => false,
                            'msg' => "شما از این بازی محروم شدید ",
                        ]);
                    } else {
                        // در صورت درخواست عادی، ریدایرکت به صفحه دیگر
                        return back()->withErrors(['error' => 'شما از این بازی محروم شدید']);
                    }
                }
            } catch (Exception $e) {
                //  Log::channel('debug')->error('Competition updated:', $changes);
                Log::channel("debug")->error('middleware  CheckParticipantIsBan Error :', [$e->getMessage()]);

                return $next($request);
            }
        }

        return $next($request);
    }

    private function fetchCompetitionID(Request $request)
    {
        $competitionId = $request->route('id');
        if (empty($competitionId)) {
            $competitionId = $request->route('competition_id');
        }

        if (empty($competitionId)) {
            throw  new Exception("شناسه خالی است ");
        }


        return (int) $competitionId;
    }

    private function getCompetition(int $competitionId): Competition
    {
        $competition = Competition::find($competitionId);

        if (empty($competitionId)) {
            throw  new Exception("شناسه خالی است ");
        }

        return $competition;
    }
}
