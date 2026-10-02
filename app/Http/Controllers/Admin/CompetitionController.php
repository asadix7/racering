<?php

namespace App\Http\Controllers\Admin;

use App\Competition\Commands\CancelCompetitionCommand;
use App\Enums\CompetitionStatus;
use App\Http\Controllers\Controller;
use App\Models\Competition\Competition;
use App\Models\FrozenAssets;
use App\Models\Game;
use App\Models\User;
use App\Traits\DateConverter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Morilog\Jalali\Jalalian;

class CompetitionController extends Controller
{
    use DateConverter;

    public function __construct()
    {
        $this->middleware('auth');
    }
    public function index(Request $request)
    {


        $allCreators   = User::whereHas('competitions')->get();
        $allCategories = Game::whereHas('competitions')->get();

        [$orderSumsFiltered , $orderSumsAll ] = $this->getTotalSumByStatus($request);



        $competitions =$this->getTableRows($request);


        return view('admin.competitions',
            compact('competitions', 'allCreators', 'allCategories','orderSumsFiltered', 'orderSumsAll')
        );
    }

    public function delete(Request $request, $id)
    {
        $id          = (int) $id;
        $competition = Competition::find($id);

        /** @var CancelCompetitionCommand $CancelCompetitionCommand */
        $CancelCompetitionCommand = app()->make(CancelCompetitionCommand::class);

        $creator = $competition->creator();


        if ($competition) {
             DB::transaction(function () use ($competition, $CancelCompetitionCommand) {
                $CancelCompetitionCommand->invokeCancelCompetition($competition, false);
                $CancelCompetitionCommand->refundCancellationFrozenAssets($competition);
                // حذف همه مسابقات مرتبط
                $competition->matches()->delete();
                // حذف همه افراد مرتبط
                $competition->participants()->delete();
                $competition->comments()->delete();
                $competition->meta()->delete();
                $competition->likes()->delete();
                $competition->logs()->delete();
                $competition->invites()->delete();
                $competition->restrictions()->delete();
                $competition->notifications()->delete();
                // حذف خود مسابقه
                $competition->delete();
                 ; // بازگرداندن true در صورت موفقیت
            });
        }

        return Redirect::route('admin.competitions.all')->with('success', 'با موفقت ثبت شد');
    }


    private function getFilteredParams($request)
    {// گرفتن پارامترهای جستجو
        $user_id = $request->user_id ?? null;
        $title = $request->key  ?? 0;
        $game_id   =$request->cat_id    ?? 0;
        $status  = $request->status_id  ?? 0;
        $from    = $request->from    ?? null;
        $to      = $request->to      ?? null;

        return [$user_id, $status, $from, $to,$game_id,$title];
    }

    private function getTotalSumByStatus(Request $request)
    {
        // گرفتن پارامترهای جستجو
        [$user_id, $status, $from, $to,$game_id,$title] = $this->getFilteredParams($request);

        if(empty($user_id) and $status < 0 and empty($from)  and empty($to)
            and empty($game_id)  and empty($title)
        ){
            $orderSumsFiltered = [] ;
        }
        else{

            $orderSumsFiltered = Competition::query()
                ->selectRaw('status, COUNT(id) as total')

                ->when($from && $to, function ($query) use ($from,$to) {
                    $fromDate = $this->convertToGregorianDate($from);
                    $toDate   = $this->convertToGregorianDate($to);
                    return $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->when($user_id, function ($query) use ($user_id) {
                    return $query->where('user_id', $user_id);
                })
                ->when( $status > 0, function ($query) use ($status) {
                    return $query->where('status', $status);
                })
                ->when( $game_id > 0, function ($query) use ($game_id) {
                    return $query->where('game_id', $game_id);
                })

                ->when(!empty($title) , function ($query) use ($title) {
                    return $query->orWhere('slug', 'LIKE', "%{$title}%")
                        ->orWhere('title', 'LIKE', "%{$title}%");
                })
                ->groupBy('status')
                ->get();


        }


   /*     $orderSumsAll = Competition::all()->groupBy(function($competition) {
            return $competition->status;
        })->map(function($group) {
            return $group->count();
        });*/


        $orderSumsAll = Competition::query()
            ->selectRaw('status, COUNT(id) as total')
            ->groupBy('status')
            ->get();


        return [$orderSumsFiltered ,$orderSumsAll ];

    }
    private function getTableRows(Request $request)
    {
        [$user_id, $status, $from, $to,$game_id,$title] = $this->getFilteredParams($request);
        $limit = config('app.admin.pagination_limit');


        $competitions = Competition::query()
            ->with(["gameData:name,id"])
            ->when($from && $to, function ($query) use ($from,$to) {
                $fromDate = $this->convertToGregorianDate($from);
                $toDate   = $this->convertToGregorianDate($to);
                return $query->whereBetween('created_at', [$fromDate, $toDate]);
            })
            ->when($user_id, function ($query) use ($user_id) {
                return $query->where('user_id', $user_id);
            })
            ->when( $status > 0, function ($query) use ($status) {
                return $query->where('status', $status);
            })
            ->when( $game_id > 0, function ($query) use ($game_id) {
                return $query->where('game_id', $game_id);
            })
            ->when(!empty($title) , function ($query) use ($title) {
                return $query->orWhere('slug', 'LIKE', "%{$title}%")
                    ->orWhere('title', 'LIKE', "%{$title}%");
            });

      //  dd($competitions->orderBy('id', 'DESC')->toSql());

        return $competitions->orderBy('id', 'DESC')->paginate($limit)->withQueryString();

    }


}
