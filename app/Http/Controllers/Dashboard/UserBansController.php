<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Competition\Competition;
use App\Models\CompetitionBan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class UserBansController extends Controller
{
    private const FOLLOWING_PER_PAGE = 6;
    //Get Authenticated User
    const MAKED_BAN = 0;
    private User $user;
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            return $next($request);
        });
    }



    public function removeBan(int $id){

       $row =  CompetitionBan::query()
            ->where([
                ['id', '=', $id],
                ['creator_id', '=',$this->user->id]
                ])
            ->delete();

        return redirect()->back()->with('success', 'درخواست با موافقیت انجام شد ');

    }

    //Following Users
    public function myBanUsers()
    {
        return view('frontend.dashboard.ban-users', [
            'user' => $this->user,
        ]);
    }

    //Ajax Following Users
    public function ajaxBanUsers(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
        }
        else {
            $result['currentPage'] = $page = $request->has('page') ? (int)$request->get('page') : 1;
            $result['perPage']     = self::FOLLOWING_PER_PAGE;
            $skip                  = ($page * self::FOLLOWING_PER_PAGE) - self::FOLLOWING_PER_PAGE;
            $searchFiled             = $request->get('s', null);

            $type = morphName(User::class);


            $type_show = (int)$request->get('type', 0);


            if ($type_show == self::MAKED_BAN) {
                $users  = $this->user->competitionCreatorBans()
                    ->with(["competition", "users" ])
                    ->latest();
            }
            else {
                $users  = $this->user->isBanForThisCompetition()
                    ->with(["competition", "creator" ])
                    ->groupBy("creator_id")
                    ->latest();
            }

            if ($searchFiled) {

                $users->where(function ($query) use ($searchFiled) {
                    // Search in `users` (banned user)
                    $query->whereHas('users', function ($q) use ($searchFiled) {
                        $q->where('username', 'LIKE', "%$searchFiled%")
                            ->orWhere('fname', 'LIKE', "%$searchFiled%")
                            ->orWhere('lname', 'LIKE', "%$searchFiled%")
                            ->orWhere('displayName', 'LIKE', "%$searchFiled%");
                    });

                    // Search in `creator` (person who issued the ban)
                    $query->orWhereHas('creator', function ($q) use ($searchFiled) {
                        $q->where('username', 'LIKE', "%$searchFiled%")
                            ->orWhere('fname', 'LIKE', "%$searchFiled%")
                            ->orWhere('lname', 'LIKE', "%$searchFiled%")
                            ->orWhere('displayName', 'LIKE', "%$searchFiled%");
                    });
                });
            }


            $result['type'] = $type;
            $result['countAll'] = (clone $users)->get()->count();
            $result['users'] = $users->skip($skip)->take(self::FOLLOWING_PER_PAGE)
                ->get()->map(function ($row) use($type_show) {
                    /**  @var Competition $competition
                      ** @var CompetitionBan $row
                      ** @var User $user
                      ** @var User $creator‍
                     */
                    $competition = $row->competition;
                    $user = $row->users;
                    $removeLink = route("dashboard.removeBan",["id"=>$row->id]);

                    if ($row->permanent == 1) {
                        $date = "دائم";
                    } else {
                        $date = Pdate($row->end_at);
                    }



                    if($type_show != self::MAKED_BAN){
                        $user = $row?->creator;
                        $removeLink = "";
                    }
                  return [
                        'id'          => $user->id,
                        'displayName' => $user->displayName(),
                        'avatar'      => $user->avatar('xs'),
                        'username'    => $user->username,
                        'competition'    => $competition->displayNameWithLink(),
                        'reason'         => $row->reason,
                        'removeLink'         => $removeLink,
                        'date'         => $date,
                        'url'         => $user->url(),
                        'status'      => $user->status(),
                    ];
            });
        }
        return $result;
    }
}
