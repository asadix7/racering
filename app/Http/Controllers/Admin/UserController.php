<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FrozenAssetTypes;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\City;
use App\Models\Competition\Competition;
use App\Models\Console;
use App\Models\FrozenAssets;
use App\Models\Game;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserProfileGame;
use App\Models\userRestriction;
use App\Models\WalletTransaction;
use App\Notifications\Admin\IdentifyRequestAcceptedNotification;
use App\Rules\NoNumbers;
use App\Rules\PhoneNumber;
use App\Rules\Username;
use Carbon\Carbon;
use Exception;
use Hekmatinasser\Verta\Facades\Verta;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Morilog\Jalali\Jalalian;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $limit = config('app.admin.pagination_limit');
        $count = User::all()->count();

        //Search
        if ($request->filled('q') && $request->get('in') == 'users') {
            $query = $request->get('q');

            if (is_numeric($query)) {
                $col = 'phone';
            } elseif (filter_var($query, FILTER_VALIDATE_EMAIL)) {
                $query = substr($query, 1, -1);
                $col   = 'email';
            } else {
                $col = 'username';
            }
        }



        $fname       = $request->fname      ?? 0;
        $lname       = $request->lname      ?? 0;
        $sname       = $request->sname      ?? 0;
        $phoneEmil       = $request->phoneEmil      ?? 0;
        $createFrom  = $request->createFrom ?? 0; // مقدار user_id مورد نظر
        $province_id = $request->province   ?? 0;
        $city_id     = $request->city       ?? 0;


        $filter_by_identity = $request->identified ?? -1;

        $age      = convert2english( $request->age ?? 0 ) ;
        $userType = $request->userType ?? -1;

        $competition_id = $request->competition_id ?? 0; // مقدار user_id مورد نظر


        $users = User::query();

        $users->where(function ($query) use ($fname, $lname, $sname, $phoneEmil) {
            if (!empty($fname)) {
                $query->orWhere('fname', 'LIKE', "%{$fname}%");
            }
            if (!empty($lname)) {
                $query->orWhere('lname', 'LIKE', "%{$lname}%");
            }
            if (!empty($sname)) {
                $query->orWhere('displayName', 'LIKE', "%{$sname}%")
                        ->orWhere('username', 'LIKE', "%{$sname}%");
            }

            if (!empty($phoneEmil)) {
                $query->orWhere('phone', 'LIKE', "%{$phoneEmil}%")
                    ->orWhere('email', 'LIKE', "%{$phoneEmil}%");
            }
        });

        if ($filter_by_identity >= 0) {
            $users->whereHas('meta', function ($q) use ($filter_by_identity) {
                $q->where('key', 'identified')->where('value', $filter_by_identity); // فیلتر کاربران identified
            });
        }
        if ($competition_id > 0) {
            $users->whereHas('competitions', function ($q) use ($competition_id) {
                $q->where('competitions.id', $competition_id); // فیلتر کاربران identified
            });
        }
        if ($age > 0) {
            $users->where(function ($q) use ($age) {

                $currentYearShamsi = Verta::now()->year; // سال جاری شمسی
                $targetYearShamsi = $currentYearShamsi - $age; // سال شمسی متولدین این سن
                $targetYearMiladi = Verta::createJalali($targetYearShamsi, 1, 1)->datetime()->format("Y");
                $q->whereYear('birthday', '=', $targetYearMiladi);

            });
        }
        if (!empty($createFrom)) {
            $from = convert2english($createFrom); // "1402-7-20-07-04" or datepicker "23:58 2026/10/20"
            if (preg_match('/^(\d{1,2}):(\d{1,2})\s+(\d{4})\/(\d{1,2})\/(\d{1,2})$/', trim($from), $m)) {
                [, $hour, $minute, $year, $month, $day] = array_map('intval', $m);
            } else {
                $fromParts = explode('-', $from);
                if (count($fromParts) != 5) {
                    throw new Exception("Invalid 'from' date format: {$from}");
                }
                [$year, $month, $day, $hour, $minute] = array_map('intval', $fromParts);
            }
            // Years above 1700 are already Gregorian
            $fromDate = $year > 1700
                ? Carbon::create($year, $month, $day, $hour, $minute)
                : (new Jalalian($year, $month, $day, $hour, $minute))->toCarbon();
            $users->whereDate('created_at', '>=', $fromDate);
        }
        if (!empty($province_id)) {
            $province_id = convert2english($province_id);
            $users->where('province_id', $province_id);
        }
        if (!empty($city_id)) {
            $city_id = convert2english($city_id);
            $users->where('city_id', $city_id);
        }
        if (($userType) >= 0) {
            $users->where('type', $userType);
        }




        $limit = config('app.admin.pagination_limit');
        $users = $users->orderBy('id', 'DESC')->paginate($limit)->withQueryString();


        //Search


        //   $users = $users->paginate($limit);

        $allCompetitions = Competition::query()->select("id", "title")->get()->toArray();
        $provinces       = $this->getUserProvinces();

        $cities = [];
        if ($province_id) {
            $cities = City::query()->where("province_id", $province_id)->get();
        }

        if ($users->currentPage() != 1 && $users->count() == 0) {
            return Redirect::route('admin.users.all');
        }

        return view('admin.users', compact(
            'users',
            'count',
            'allCompetitions',
            "cities",
            'provinces',
            'filter_by_identity'
        ));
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

    public function create(Request $request)
    {
        $request->merge([
            'birthday' => convert2english($request->get('birthday')),
        ]);

        //Validation
        $validations = [
            'username'    => ['required', 'string', 'max:255',/* 'min:3' , */ 'unique:users', new Username()],
            'displayName' => ['required', 'string', 'max:255'],
            'fname'       => ['nullable', 'string', 'max:255', new NoNumbers()],
            'lname'       => ['nullable', 'string', 'max:255', new NoNumbers()],
            'email'       => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone'       => ['required', 'string', 'max:16', 'min:11', new PhoneNumber(), 'unique:users'],
            'birthday'    => ['required', 'string'],
            'gender'      => ['required', 'integer', 'min:0', 'max:9'],
            'password'    => ['required', 'min:6', 'max:128'],
        ];
        $request->validate($validations);

        $birthday = $request->get('birthday');
        if (!empty($birthday)) {
            $birthday = convert2english($birthday);
        }

        $birthday = Gdate(explode("/",$birthday));

        //Create User
        $user                    = new User();
        $user->username          = slugify($request->get('username'));
        $user->displayName       = $request->get('displayName');
        $user->fname             = $request->get('fname');
        $user->lname             = $request->get('lname');
        $user->email             = $request->get('email');
        $user->phone             = $request->get('phone');
        $user->birthday          = $birthday;
        $user->gender            = $request->get('gender');
        $user->password          = Hash::make($request->get('password'));
        $user->email_verified_at = $user->phone_verified_at = Carbon::now();
        $user->save();
        return ['ok' => true, 'url' => route('admin.users.edit', $user->id)];
    }

    public function edit($id, Request $request)
    {
        // User Info
        $user = User::query()->with(["profileGames"])->where("id",$id)->first();
        if (is_null($user)) {
            return Redirect::route('admin.users.all');
        }


        $ticketCategories = Category::where('type', morphName(Ticket::class))->get()->pluck('id', 'name');

        $type        = $request->type ?? 0;
        $title       = $request->key  ?? 0;
        $title_posts = $title_comments = '';
        if ($type == "comments") {
            $title_comments = $title;
        } elseif ($type == "posts") {
            $title_posts = $title;
        }


        $tweets = $user->tweeted()->latest()
            ->where(function ($query) use ($title_posts) {
                if (!empty($title_posts)) {
                    $query->where('title', 'LIKE', "%$title_posts%");
                }
            })->get();

        $logs = $user->User_change_data()->latest()->get();



        $comments = $user->comments()->latest()
            ->where(function ($query) use ($title_comments) {
                if (!empty($title_comments)) {
                    $query->where('title', 'LIKE', "%$title_comments%");
                }
            })
            ->get();

        $deleted = $user->Activitylog()->latest()->get();




        $userRestrictions = $user->userRestrictions()->select("restriction_type")->get()->pluck("restriction_type")->toArray();

        $walletTransactions = $user->wallTransactions()->latest()->paginate(20)->withQueryString();
        $checkouts = FrozenAssets::where(['frozen_assets.type' => 'withdraw_request'])
            ->join('users', function ($join) {
                $join->on('users.id', '=', 'frozen_assets.user_id');
            })
            ->leftJoin('cards', function ($join) {
                $join->on('users.id', '=', 'cards.user_id');
            })
            ->leftJoin('meta', function ($join) {
                $join->on('meta.metable_id', '=', 'frozen_assets.id')
                    ->where('meta.metable_type', '=', morphName(FrozenAssets::class))
                    ->where('meta.key', '=', 'result');
            })->where('frozen_assets.user_id',$user->id)
            ->groupBy('frozen_assets.id')
            ->select('frozen_assets.*', 'meta.value', 'users.username', 'users.fname', 'users.lname', 'users.email', 'users.phone', 'users.displayName', 'cards.name', 'cards.iban', 'cards.account_number')
            ->orderByRaw('frozen_assets.status=1 DESC,frozen_assets.created_at DESC')
            ->paginate(10)->withQueryString();

        $orders = $user->orders()->with("competitions")->latest()->paginate(20)->withQueryString();
        return view('admin.user', [
            'user'             => $user,
            'tweets'           => $tweets,
            'consoles'      => Console::all(),

            'comments'         => $comments,
            'deleted'          => $deleted,
            'userRestrictions' => $userRestrictions,
            'assets' => $user->frozenAssets()->where(['type' => FrozenAssetTypes::ADMINBLOCK])->latest()->get(),
            'logs'             => $logs,
            'cards'            => $user->cards()->orderByRaw('status = 1 DESC,created_at DESC')->get(),
            'documents'        => $user->identity()->orderByRaw('status = 1 DESC,created_at DESC')->get(),
            'ticketCategories' => $ticketCategories,
            'walletTransactions' => $walletTransactions,
            'checkouts' => $checkouts,
            'orders' => $orders,
        ]);
    }

    public function update(Request $request, $id)
    {
        //Find User
        $user = User::find($id);
        if (is_null($user)) {
            return Redirect::route('admin.users.all');
        }

        $validations = [
            'docs'           => ['nullable', 'array'],
            'docs.*'         => ['array'],
            'docs.*.status'  => ['integer', 'in:' . implode(',', array_keys((array)config('app.identifyStatuses')))],
            'cards'          => ['nullable', 'array'],
            'cards.*'        => ['array'],
            'cards.*.status' => ['integer', 'in:' . implode(',', array_keys((array)config('app.identifyStatuses')))],
        ];



        $isVIP = $request->get('isVIP');


        if ($request->get('tab') == 'profileForm') {
            //Validations

            if ($user->username != $request->get('username')) {
                $user->username          = $request->get('username');
                $validations['username'] = ['required', 'string',/* 'max:64', 'min:3',*/ 'unique:users', new Username()];
            }


            $gameUsername = $request->input('gameUsername');
            if ($gameUsername) {

                $gameIds   = $request->input('gameid');



                if ($gameIds) {
                    UserProfileGame::where('user_id', $id)->delete();
                }
                $errorAccount = [];

                foreach ($gameIds as $key => $consoleID) {
                    $account_name = $gameUsername[$key];
                    if ($this->isGameIDDuplicate($account_name, (int)$consoleID)) {
                        $errorAccount[] = "آی دی  $account_name   قبلا ثبت شده";

                    } else {
                        if(!empty($account_name)){

                            UserProfileGame::create([
                                'user_id'      => $id,
                                'console_id'   => (int)$consoleID,
                                'account_name' => $account_name,
                            ]);
                        }

                    }
                    if($errorAccount){
                        return back()->with('status', ['returnTo' => 'editProfile', 'class' => 'alert-warning', 'type' => 'warning', 'message' => 'مشکلی در اطلاعات پروفایل وجود دارد'])->withErrors($errorAccount);

                    }
                }

            }



            if ($user->email != $request->get('email')) {
                $user->email          = $request->get('email');
                $validations['email'] = ['required', 'string', 'email', 'max:255', 'unique:users'];
            }
            if ($user->phone != $request->get('phone')) {
                $user->phone          = $request->get('phone');
                $validations['phone'] = ['required', 'string', 'max:16', 'min:11', new PhoneNumber(), 'unique:users'];
            }



            
            $request->merge([
                'birthday' => convert2english($request->get('birthday')),
            ]);

            $validations['birthday'] = ['required', 'string'];

           $user->birthday          = Gdate(explode("/",$request->get('birthday')));
           // $user->birthday          = $request->get('birthday');


            $user->displayName          = $request->get('displayName');
            $validations['displayName'] = ['required', 'string', 'max:255'];

            $user->fname          = $request->get('fname');
            $validations['fname'] = ['nullable', 'string', 'max:255'];

            $user->lname          = $request->get('lname');
            $validations['lname'] = ['nullable', 'string', 'max:255'];

            $user->status          = $request->get('status');
            $validations['status'] = ['nullable', 'string', 'max:255'];

            if ($request->filled('biography')) {
                $biography        = $user->meta()->firstOrNew(['key' => 'biography']);
                $biography->value = $request->get('biography');
                $biography->save();
            }

            if ($request->filled('country_id')) {
                $user->country_id          = $request->get('country_id');
                $validations['country_id'] = ['required', 'integer', 'exists:countries,id'];
            }

            if ($request->filled('province_id')) {
                $user->province_id          = $request->get('province_id');
                $validations['province_id'] = ['required', 'integer', 'exists:provinces,id'];
            }

            if ($request->filled('city_id')) {
                $user->city_id          = $request->get('city_id');
                $validations['city_id'] = ['nullable', 'integer', 'exists:cities,id'];
            }

            $user->gender          = $request->get('gender');
            $validations['gender'] = ['required', 'integer', 'min:0', 'max:2'];

            if ($request->hasFile('profilePicture') && $request->file('profilePicture')->isValid()) {
                $pictureValidator = Validator::make($request->all(), ['profilePicture' => "max:20000|mimes:png,jpg,jpeg"]);
                if (!$pictureValidator->fails()) {
                    $media = uploadMedia($request->file('profilePicture'), 'users');
                    $user->meta()->create(['key' => 'avatar', 'value' => $media->id]);
                }
            }
            $socials = [];
            foreach ((array)$request->get('socials') as $key => $value) {
                if (!empty($value)) {
                    $validations[$key] = ['string', 'max:255', 'min:3', new Username()];
                    $socials[]         = [
                        "type"     => "social",
                        "on"       => $key,
                        "username" => $value,
                    ];
                }
            }
            $user->socials = $socials;


            $validator = Validator::make($request->all(), $validations);

            if ($validator->fails()) {
                $errors = $validator->messages();
                return back()->with('status', ['returnTo' => 'editProfile', 'class' => 'alert-warning', 'type' => 'warning', 'message' => 'مشکلی در اطلاعات پروفایل وجود دارد'])->withErrors($errors);
            } else {
                $user->save();
                return back()->with('status', ['returnTo' => 'editProfile', 'class' => 'alert-success', 'type' => 'success', 'message' => 'تنظیمات پروفایل با موفقیت آپدیت شد']);
            }
            //end Edit Tab
        }
        elseif ($request->get('tab') == 'settingsForm') {
            //Validations

            //Validate Game Rankings
            $validations['gameRankings']   = ['nullable', 'array'];
            $validations['gameRankings.*'] = ['required', 'integer'];

            if (auth()->user()->id != $user->id) {
                $user->type          = $request->input('type'); // input(), not get(): get() prefers ?type=posts from the edit page query string
                $validations['type'] = ['required', 'integer',"not_in:1", 'min:0'];
            }

            if (!empty($request->get('password'))) {
                $user->password          = Hash::make($request->get('password'));
                $validations['password'] = ['required', 'string', 'min:8', 'max:128', 'confirmed'];
            }

            // checked only when changed, so accounts that already share a code can still be edited
            if ($user->code_melli != $request->get('code-melli')) {
                if ($request->filled('code-melli')) {
                    $request->merge(['code-melli' => convert2english($request->input('code-melli'))]);
                    $validations['code-melli'] = [new \App\Rules\UniqueNationalCode($user->id)];
                }
                $user->code_melli = $request->get('code-melli');
            }
            // The admin settings form has no card-number input; only change it when one is actually sent
            if ($request->has('cart-number') && $user->cart_number != $request->get('cart-number')) {
                $user->cart_number = $request->get('cart-number');
            }

            $email_verified = !is_null($user->email_verified_at) ? 'on' : 'off';
            if ($email_verified != $request->get('email_verified')) {
                $user->email_verified_at = $request->get('email_verified') == 'on' ? date('Y-m-d H:i:s') : null;
            }

            $phone_verified = !is_null($user->phone_verified_at) ? 'on' : 'off';
            if ($phone_verified != $request->get('phone_verified')) {
                $user->phone_verified_at = $request->get('phone_verified') == 'on' ? date('Y-m-d H:i:s') : null;
            }

            /*
            if ($request->get('blueTick') === 'on'){
                $user->meta()->firstOrCreate(['key'=>'blueTick']);
            }elseif(!is_null($blueTick = $user->meta()->firstWhere('key','blueTick'))){
                $blueTick->delete();
            }
            */

            $validator = Validator::make($request->all(), $validations);

            if ($validator->fails()) {
                $errors = $validator->messages();
                return back()->with('status', ['returnTo' => 'settings', 'class' => 'alert-warning', 'type' => 'warning', 'message' => 'مشکلی در اعتبارسنجی بوجود آمده'])->withErrors($errors);
            }

            $user->is_VIP = $isVIP;


            //Save Game Rankings
            foreach ((array)$request->get('gameRankings') as $game_id => $gameRank) {
                $game = Game::find($game_id);
                if (!is_null($game)) {
                    //TODO: inaj bayad dorsot beshe va

                    $user->rankAction($game_id, $gameRank);
                }
            }
            $user->save();

            $identified = $user->meta()->firstOrNew(['key' => 'identified']);
            $oldValue = $identified->value; // store previous value

            $identified->value = $request->get('identified') == 'on' ? "1" : "0";
            $identified->save();

            // send notification only if it changed from 0 → 1
            if ($oldValue != $identified->value && $identified->value == "1") {
                Notification::send($user, new IdentifyRequestAcceptedNotification());
            }

            if ($isVIP) {
                // تنظیم تاریخ انقضای VIP برای یک هفته بعد
                $expiredAt = now()->addWeek();
                $meta = $user->meta()->firstOrNew(['key' => 'isPro']);
                $meta->value = json_encode([
                    'expired_at' => $expiredAt->toDateTimeString(),
                ]);

                $meta->save();
            }
            else {
                // حذف تاریخ انقضا اگر کاربر VIP نیست
                $meta = $user->meta()->firstWhere(['key' => 'isPro']);
                if ($meta) {
                    $meta->delete();
                }
            }


            return back()->with('status', ['returnTo' => 'settings', 'class' => 'alert-success', 'type' => 'success', 'message' => 'تنظیمات حساب با موفقیت ذخیره شد']);

        }
        elseif ($request->get('tab') == 'financial') {
            try {

                $this->financialAction($request, $user);

                return back()->with('status', ['returnTo' => 'finance', 'class' => 'alert-success',
                            'type' => 'success', 'message' => 'تنظیمات  با موفقیت ذخیره شد']);
            } catch (Exception $exception) {
                return back()->with(
                    'status',
                    ['returnTo'   => 'finance', 'class' => 'alert-warning', 'type' => 'warning',
                        'message' => 'مشکلی در اعتبارسنجی بوجود آمده']
                )->withErrors($exception->getMessage());
            }




        }
        elseif ($request->get('tab') == 'docsForm') {
            $identities = $user->identity()->whereIn('id', array_keys((array)$request->get('docs')))->get();
            foreach ($identities as $identity) {
                $identity->status = (int)@$request->get('docs')[$identity->id]['status'];
                $identity->save();
            }
            return back()->with('status', ['returnTo' => 'documents', 'class' => 'alert-success', 'type' => 'success', 'message' => 'تنظیمات هویتی با موفقیت ذخیره شد']);
        }
        elseif ($request->get('tab') == 'cardsForm') {
            // cards
            $cards = $user->cards()->whereIn('id', array_keys((array)$request->get('cards')))->get();
            foreach ($cards as $card) {
                $card->status = (int)@$request->get('cards')[$card->id]['status'];
                $card->save();
            }
            return back()->with('status', ['returnTo' => 'cardsForm', 'class' => 'alert-success', 'type' => 'success', 'message' => 'تنظیمات بانکی با موفقیت ذخیره شد']);
        }
        elseif ($request->get('tab') == 'userRestriction') {
            // cards
            $this->addRestrictionToUser($request, $user);

            return back()->with('status', ['returnTo' => 'ban', 'class' => 'alert-success', 'type' => 'success', 'message' => 'تنظیمات  با موفقیت ذخیره شد']);
        }

        return back()->with('status', ['returnTo' => 'settings', 'class' => 'alert-success', 'type' => 'success', 'message' => 'تنظیمات  با موفقیت ذخیره شد']);


       // return back()->with('status', ['returnTo' => 'editProfile', 'class' => 'alert-warning', 'type' => 'warning', 'message' => 'تب موردنظر وجود ندارد']);
    }


    public function addRestrictionToUser(Request $request, User $user)
    {
        $user->userRestrictions()->delete();
        $data = [];
        foreach ($request->userRestriction ?? [] as $itemType => $value) {
            $data[] = [
                'user_id'          => $user->id,
                "restriction_type" => $itemType,
                "is_active"        => true,
                "created_at"       => Carbon::now(),
                "updated_at"       => Carbon::now(),
            ];
        }
        UserRestriction::query()->insert($data);
    }



    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return Response
     */
    public function destroy($id)
    {
        if (auth()->id() != $id && $id != '1') {
            $user = User::find($id);
            $user->username = 'deleted'.$id;
            $user->save();
            $user->delete();
            return Redirect::route('admin.users.all')->with('status', 'کاربر با موفقیت حذف شد');
        } else {
            return Redirect::route('admin.users.all')->with('status', 'شما مجاز به حذف این کاربر نیستید');
        }
    }

    private function financialAction(Request $request, $user)
    {


        $validated = $request->validate([
            'wallet' => ['required', 'integer', 'min:0'],
            'backToWallet' => ['nullable', 'array'],
            'backToWallet.*' => ['required', 'integer', 'distinct'],
        ]);

        DB::transaction(function () use ($user, $request, $validated) {
            $lockedUser = User::lockForUpdate()->findOrFail($user->id);
            $assetIds = $validated['backToWallet'] ?? [];
            $assets = $lockedUser->frozenAssets()
                ->where('type', FrozenAssetTypes::ADMINBLOCK)
                ->whereIn('id', $assetIds)
                ->lockForUpdate()
                ->get();

            if ($assets->count() !== count($assetIds)) {
                throw new Exception('دارایی مسدودشده برای این حساب معتبر نیست.');
            }

            $this->updateWalletAndReleaseAssets($request, $lockedUser, $assets);
        }, 3);
    }

    private function updateWalletAndReleaseAssets(Request $request, User $user, $assets): void
    {
        $user->wallet = $request->get('wallet');
        $adminBlock = $request->get('adminBlock');

        if ($adminBlock) {
            $freezeAsset = $user->frozenAssets()->create([
                'amount'         => convert2english($adminBlock),
                'type'           => FrozenAssetTypes::ADMINBLOCK,
                'status'         => 1,
                'competition_id' =>null,
            ]);
            WalletTransaction::create([
                'data' => json_encode(["walletBalance"=>$user->wallet ]),
                'user_id' => $user->id,
                'amount' => convert2english($adminBlock),
                'description' => ' بلاک شدن  توسط ادمین',
                'type' => WalletTransaction::DEBIT, // برداشت از کیف پول
                'transactionable_id' => $freezeAsset->id,
                'transactionable_type' => morphName($freezeAsset),
            ]);
            $user->wallet -= convert2english($adminBlock);

        }

        foreach ($assets as $asset) {
            $assetAmount = $asset->amount;
            $user->wallet += $assetAmount;
            $asset->delete();
            WalletTransaction::create([
                'data' => json_encode(["walletBalance"=> $user->wallet - $assetAmount ]),
                'user_id' => $user->id,
                'amount' => $assetAmount,
                'description' => 'آزاد شدن  توسط ادمین',
                'type' => WalletTransaction::CREDIT, // برداشت از کیف پول
                'transactionable_id' => $asset->id,
                'transactionable_type' => morphName($asset),
            ]);
        }

        $user->save();

    }

    private function setVipAccountByAdmin($user, Request $request)
    {
        if ($isVIP) {
            // تنظیم تاریخ انقضای VIP برای یک هفته بعد
            $expiredAt = now()->addWeek();
            $meta = $user->meta()->firstOrNew(['key' => 'isPro']);
            $meta->value = json_encode([
                'expired_at' => $expiredAt->toDateTimeString(),
            ]);
            $meta->save();
        } else {
            // حذف تاریخ انقضا اگر کاربر VIP نیست
            $meta = $user->meta()->firstWhere(['key' => 'isPro']);
            if ($meta) {
                $meta->delete();
            }
        }


    }


    private function isGameIDDuplicate(mixed $account_name, int $consoleID)
    {
        return  UserProfileGame::where([
                'account_name' => $account_name,
                'console_id'   => $consoleID])->count() > 0;
    }

}
