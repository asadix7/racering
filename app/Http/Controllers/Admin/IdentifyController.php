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
            ->where(function ($query) {
                $query->whereHas('identity', fn($q) => $q->where('status', 0))
              ->orWhereHas('cards', fn($q)   => $q->where('status', 0));
    })
            ->withCount([
                'identity' => fn($q) => $q->where('status', 0),
        'cards'    => fn($q) => $q->where('status', 0),
    ])
    ->leftJoin('meta', function ($join) {
        $join->on('users.id', '=', 'meta.metable_id')
            ->where([
                'meta.metable_type' => morphName(User::class),
                'meta.key'          => 'identified',
            ]);
    })
        ->select('users.*') // مهم بعد از join
        // ستون کمکی برای مرتب‌سازی: احرازنشده=0، احرازشده=1
        ->selectRaw("
        CASE 
            WHEN meta.value IS NULL OR meta.value = 0 THEN 0
            ELSE 1
        END AS is_verified
    ");

// ... فیلترهایتان (user_id/phone/...)

$usersQuery
    // احرازنشده‌ها اول، سپس احرازشده‌ها
    ->orderBy('is_verified', 'asc')
    // سپس به دلخواه روی زمان
    ->orderBy('users.updated_at', 'asc');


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
