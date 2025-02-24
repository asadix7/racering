<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Competition\Competition;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Morilog\Jalali\Jalalian;

class IdentifyController extends Controller
{
    public function index(Request $request)
    {
        $limit = config('app.admin.pagination_limit');

        $user_id = (int) $request->get('user_id', 0);  // مقدار user_id به طور پیش‌فرض صفر است

        $fname              = $request->fname      ?? 0;
        $lname              = $request->lname      ?? 0;
        $sname              = $request->sname      ?? 0;
        $competition_id = $request->competition_id ?? 0; // مقدار user_id مورد نظر

        $province_id    = $request->province       ?? 0;
        $city_id        = $request->city         ?? 0;
        $phone        = $request->phone         ?? 0;
        $codemeli        = $request->codemeli         ?? 0;

        $createFrom     = $request->createFrom     ?? 0; // مقدار user_id مورد نظر


        $usersQuery = User::query()
            // گروه کردن شرط‌ها برای مدارک هویتی و کارت‌های بانکی
            ->where(function ($query) {
                $query->whereHas('identity', function ($q) {
                    $q->where('status', '=', 0);  // فیلتر مدارک هویتی با وضعیت 0
                })
                    ->orWhereHas('cards', function ($q) {
                        $q->where('status', '=', 0);  // فیلتر کارت‌های بانکی با وضعیت 0
                    });
            })
            // شمردن تعداد مدارک هویتی و کارت‌های بانکی با وضعیت 0
            ->withCount([
                'identity' => function ($q) {
                    $q->where('status', '=', 0);
                },
                'cards' => function ($q) {
                    $q->where('status', '=', 0);
                }
            ])
            ->leftJoin('meta', function ($join) {
                $join->on('users.id', '=', 'meta.metable_id')
                    ->where([
                        'meta.metable_type' => morphName(User::class),
                        'meta.key'          => 'identified',
                    ]);
            });


        if ($user_id > 0) {
            $usersQuery->where('users.id', $user_id);
        }
        if (!empty($phone)) {
            $usersQuery->where('users.phone', 'LIKE', "%{$phone}%");
        }
        if (!empty($codemeli)) {
            $usersQuery->where('users.code_melli', 'LIKE', "%{$codemeli}%");
        }

        $usersQuery->where(function ($query) use ($fname, $lname, $sname) {
            if (!empty($fname)) {
                $query->where('fname', 'LIKE', "%{$fname}%");
            }
            if (!empty($lname)) {
                $query->orWhere('lname', 'LIKE', "%{$lname}%");
            }
            if (!empty($sname)) {
                $query->orWhere('displayName', 'LIKE', "%{$sname}%")
                    ->orWhere('username', 'LIKE', "%{$sname}%");
            }
        });

        if ($competition_id > 0) {
            $usersQuery->whereHas('competitions', function ($q) use ($competition_id) {
                $q->where('competitions.id', $competition_id);
            });
        }

        if (!empty($province_id)) {
            $usersQuery->where('province_id', $province_id);
        }

        if (!empty($city_id)) {
            $usersQuery->where('city_id', $city_id);
        }

        $usersQuery->orderByRaw('meta.value IN (0,NULL) DESC, users.updated_at ASC');

        // اجرای کوئری و دریافت نتایج
        $users = $usersQuery->paginate($limit) ->withQueryString();  // تعداد نتایج در هر صفحه





        $allCompetitions = Competition::query()->select("id", "title")->get()->toArray();
        $provinces       = $this->getUserProvinces();

        $cities = [];
        if($province_id){
            $cities = City::query()->where("province_id",$province_id)->get();
        }


        $allCompetitions = Competition::query()->select("id", "title")->get()->toArray();


        return view('admin.identify', [
            'users' => $users,
            "cities"=> $cities,
            "allCompetitions"=> $allCompetitions,
            'provinces'=> $provinces,
            'uniqueUserNames' =>  User::all()
        ]);
    }

    protected function getUserProvinces()
    {
        $this->user = Auth::user();
        $country    = $this->user->country()->first();

        if ($country) {
            return $country->provinces()->get();
        }

        return [];
    }


}
