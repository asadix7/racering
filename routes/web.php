<?php


use App\Http\Controllers\Admin\CheckoutController;
use App\Http\Controllers\Admin\DiscountController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\api\WalletController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Dashboard\FollowingController;
use App\Http\Controllers\Dashboard\HomeController;
use App\Http\Controllers\Frontend\BlogController;
use App\Http\Controllers\Frontend\CompetitionController;
use App\Http\Controllers\Frontend\ProfileController;
use App\Http\Controllers\Frontend\RankingController;
use App\Http\Controllers\Frontend\SearchController;
use App\Http\Controllers\Frontend\TagController;
use App\Http\Controllers\Dashboard\UserProfileController;
use App\Http\Controllers\Profile\BlockController;
use App\Jobs\SendInactiveUserNotificationJob;
use App\Models\Competition\Competition;
use App\Models\Console;
use App\Models\Game;
use App\Models\Tweet;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Route;
use App\Models\Options;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
Auth::routes();
    use App\Services\RankingService;
Route::get('/refresh-captcha', function () {
    return response()->json(['captcha' => captcha_src('flat')]);
});
Route::get('/dev-login/{id}', function ($id) {
    if (!app()->isLocal()) abort(404);
    $user = \App\Models\User::findOrFail($id);
    auth()->login($user, true);
    return redirect('/tournaments');
});
Route::get('test',function (){

$service = app(RankingService::class);

$playerA = [
    'id'         => 101,
    'rank'     => 1520,
    'matches'    => 28,
    'today_gain' => 18, // how much positive gain they've already earned today
];

$playerB = [
    'id'         => 202,
    'rank'     => 1675,
    'matches'    => 210,
    'today_gain' => 0,
];

$result = 'DRAW'; // 'A_WIN' | 'B_WIN' | 'DRAW'
$repeatCount = 2; // third time they play today, for example
$out = $service->applyMatch($playerA, $playerB, $result, $repeatCount);
    dump($playerA);
    dump($playerB);
    dump($result);
dump($out);

// Player A: 1600 rank, 50 matches played, 10 points gained today
    $playerA = [
        'id'         => 101,
        'rank'     => 1600,
        'matches'    => 50,
        'today_gain' => 10, // today the player has gained 10 points
    ];

// Player B: 1500 rank, 200 matches played, 0 points gained today
    $playerB = [
        'id'         => 202,
        'rank'     => 1500,
        'matches'    => 200,
        'today_gain' => 0, // no gain today yet
    ];

// Let's simulate a draw in this case
    $result = 'DRAW'; // 'A_WIN' | 'B_WIN' | 'DRAW'

// Assume these two players have already played 3 matches before
    $repeatCount = 3;

    $out = $service->applyMatch($playerA, $playerB, $result, $repeatCount);
    dump($playerA);
    dump($playerB);
    dump($result);
// Output results for analysis
    dump($out);
    $playerA = [
        'id'         => 101,
        'rank'     => 1600,
        'matches'    => 50,
        'today_gain' => 10, // today the player has gained 10 points
    ];

// Player B: 1500 rank, 200 matches played, 0 points gained today
    $playerB = [
        'id'         => 202,
        'rank'     => 1500,
        'matches'    => 200,
        'today_gain' => 0, // no gain today yet
    ];

// Player A wins the match
    $result = 'A_WIN'; // 'A_WIN' | 'B_WIN' | 'DRAW'

// Assume these two players have already played 3 matches before
    $repeatCount = 3;

    $out = $service->applyMatch($playerA, $playerB, $result, $repeatCount);
    dump($playerA);
    dump($playerB);
    dump($result);
// Output results for analysis
    dump($out);
    // Player A: 1600 rank, 50 matches played, 10 points gained today
    $playerA = [
        'id'         => 101,
        'rank'     => 1600,
        'matches'    => 50,
        'today_gain' => 10, // today the player has gained 10 points
    ];

// Player B: 1500 rank, 200 matches played, 0 points gained today
    $playerB = [
        'id'         => 202,
        'rank'     => 1500,
        'matches'    => 200,
        'today_gain' => 0, // no gain today yet
    ];

// Player B wins the match
    $result = 'B_WIN'; // 'A_WIN' | 'B_WIN' | 'DRAW'

// Assume these two players have already played 3 matches before
    $repeatCount = 3;
    dump($playerA);
    dump($playerB);
    dump($result);

    $out = $service->applyMatch($playerA, $playerB, $result, $repeatCount);
    dd($out);
/*
$out example:
[
  'A' => ['delta' => +x.x, 'new_rank' => 15xx.x, 'k'=>.., 'expected'=>.., 'wnorm'=>.., 'm'=>..],
  'B' => ['delta' => -y.y, 'new_rank' => 16yy.y, ...],
]
*/

// Persist:
// Player::whereKey($playerA['id'])->update(['rank' => $out['A']['new_rank']]);
// Player::whereKey($playerB['id'])->update(['rank' => $out['B']['new_rank']]);
// Also update daily gain counter for each player:
//   new_today_gain = max(0, old_today_gain) + max(0, delta)

});
Route::get('/ca', static function () {

    #DB_DATABASE=sdfarshid_senrest
   # DB_USERNAME=sdfarshid_senrestc
    #DB_PASSWORD=Q?]dn}fmBZgh


/*    $servername = "127.0.0.1";  // آدرس سرور پایگاه داده
    $username = "sdfarshid_senrestc";  // نام کاربری پایگاه داده
    $password = "Q?]dn}fmBZgh";  // رمز عبور پایگاه داده
    $dbname = "sdfarshid_atorOnline";  // نام پایگاه داده

// تلاش برای اتصال به دیتابیس
    $conn = new mysqli($servername, $username, $password, $dbname);

// بررسی اتصال
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    echo "Connected successfully to the database.";*/

  // Artisan::call('storage:link');
    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('route:clear');
    Artisan::call('view:clear');
    Artisan::call('optimize:clear');

    return 'DONE'; //Return anything
});

Route::get('/sync-route', function () {

    Artisan::call('sync:routes');

});
Route::get('/test-email', function () {
 /*   Mail::raw('This is a test email!', function ($message) {
        $message->to('sdfarshidmousavi@gmail.com')
            ->subject('Test Email');
    });

    return 'Email sent!';*/
});


Route::get('/run-schedule', function () {
    return 'DONE'; //Return anything

    Artisan::call('schedule:run');
    return 'DONE'; //Return anything
});


Route::get('/mm', static function () {
    Artisan::call('make:migration createSmsToken');
    return 'DONE'; //Return anything
});
Route::get('/crq/{any?}', static function ($any = null) {
    if ($any) {
        // حذف کاراکترهای اضافی مانند `/`
        $name = trim($any, '/');
        $name = ucwords(strtolower($name), '/');
        $name = $name . "Request";
        // اجرای دستور Artisan با نام
        Artisan::call('make:request ' . $name);
        return 'DONE'; // Return anything
    } else {
        return 'No name provided';
    }
})->where('any', '.*');

//New
Route::get('/VerifyToken', ['as' => 'register.verify.token',
    'uses'                       => 'App\Http\Controllers\Auth\RegisterController@VerifyToken']);


Route::post('/ConfirmToken', ['as' => 'register.confirm.token',
    'uses'                         => 'App\Http\Controllers\Auth\RegisterController@ConfirmToken']);


Route::post('/WithToken',  [RegisterController::class, 'WithToken'])->name('register.with.token');
Route::get('/WithToken', ['as' => 'register.with.token',
                'uses'=> 'App\Http\Controllers\Auth\RegisterController@WithToken']);



Route::get('/SendToken', ['as' => 'register.send_token',
    'uses'                     => 'App\Http\Controllers\Auth\RegisterController@SendToken']);

Route::post('/SendToken', ['as' => 'register.send_token',
    'uses'                      => 'App\Http\Controllers\Auth\RegisterController@SendToken']);


Route::get('/user-suggestions', \App\Http\Controllers\suggestController::class);

Route::view('/moderators', 'frontend.moderators')->name('moderators');



Route::get('/', ['as' => 'home', 'uses' => 'App\Http\Controllers\Frontend\HomeController@index']); // Home Page

Route::get('/dashboard', [HomeController::class, 'index'])->name('dashboard'); // Dashboard Home Page
Route::middleware('auth')->prefix('profile-wizard')->name('profile.')->group(function () {
    Route::get('/', [\App\Http\Controllers\ProfileWizardController::class, 'show'])->name('wizard');
    Route::post('/username', [\App\Http\Controllers\ProfileWizardController::class, 'username'])->name('wizard.username');
    Route::post('/name', [\App\Http\Controllers\ProfileWizardController::class, 'name'])->name('wizard.name');
    Route::post('/avatar', [\App\Http\Controllers\ProfileWizardController::class, 'avatar'])->name('wizard.avatar');
    Route::post('/complete', [\App\Http\Controllers\ProfileWizardController::class, 'complete'])->name('wizard.complete');
    Route::post('/skip', [\App\Http\Controllers\ProfileWizardController::class, 'skip'])->name('wizard.skip');
    Route::get('/username/check', [\App\Http\Controllers\ProfileWizardController::class, 'checkUsername'])->name('wizard.username.check');
});
Route::get('/dashboard/tournament',function (){
    $liked = \auth()->user()->likes()
        ->where(['action' => 'follow', 'likeable_type' => 'User'])
        ->latest()
        ->pluck('user_id');
    $posts = Tweet::whereIn('from_id', $liked)
        ->whereNotIn('from_id', \auth()->user()->getBlockedRelationIds())
        ->inRandomOrder()
        ->take(5)
        ->get();
    //get Suggestion Competitions
    $suggestions = Competition::visible()->where('is_public', 1)
        ->orderBy('start_at', 'DESC')
        ->withCount('likes')
        ->orderBy('likes_count', 'DESC')
        ->take(2)
        ->get();

    /*
    $receivedChats = $this->user->chatReceived()->withCount(["messages"=>function($query){
        $query->where('seen', Message::UNREAD_MESSAGE);
    }])->get()->sum('messages_count');
    */






    $myCompetitions  = auth()->user()->competitions()->take(2)->get();
    $myParticipation = auth()->user()->participations()->with('competition')->take(6)->get();
        return view('frontend.dashboard.tournament',
            [
                'user'            => auth()->user(),
                'myCompetitions'  => $myCompetitions,
                'myParticipation' => $myParticipation,
                'suggestions'     => $suggestions,
                'posts'     => $posts,
        ]);
})->name('dashboard.t'); // Dashboard Home Page
Route::get('/dashboard/tweets/{id}', [HomeController::class, 'showTweet'])->name('dashboard.tweets.show');
Route::get('/dashboard/suggested-users/', function (){
    $liked = \auth()->user()->likes()
        ->where(['action' => 'follow', 'likeable_type' => 'User'])
        ->latest()
        ->pluck('user_id');
    $posts = Tweet::whereIn('from_id', $liked)
        ->whereNotIn('from_id', \auth()->user()->getBlockedRelationIds())
        ->inRandomOrder()
        ->take(5)
        ->get();
    //get Suggestion Competitions
    $suggestions = Competition::visible()->where('is_public', 1)
        ->orderBy('start_at', 'DESC')
        ->withCount('likes')
        ->orderBy('likes_count', 'DESC')
        ->take(2)
        ->get();

    /*
    $receivedChats = $this->user->chatReceived()->withCount(["messages"=>function($query){
        $query->where('seen', Message::UNREAD_MESSAGE);
    }])->get()->sum('messages_count');
    */






    $myCompetitions  = auth()->user()->competitions()->take(2)->get();
    $myParticipation = auth()->user()->participations()->with('competition')->take(6)->get();
    $presentable = User::query()
        ->where('type', '<>', '0')->orderBy('rank', 'desc')->take(10)->get();

    $suggestedUsers = User::query()
        ->where('id', '!=', auth()->id())
        ->where('type', '<>', '0')
        ->inRandomOrder()
        ->take(12)
        ->get();

    // Dense ranking: fetch all distinct ranks once, map each user to their position
    $distinctRanks = User::where('type', '<>', '0')
        ->orderBy('rank', 'desc')
        ->distinct()
        ->pluck('rank');

    $rankToPosition = $distinctRanks->values()->mapWithKeys(fn($rank, $idx) => [$rank => $idx + 1]);

    // liked() = followings (actions made by this user); likes() = followers (received)
    $followingIds = auth()->user()->liked()
        ->where(['action' => 'follow', 'likeable_type' => 'User'])
        ->pluck('likeable_id')
        ->toArray();

    // Re-query excluding already-followed users
    $suggestedUsers = User::query()
        ->where('id', '!=', auth()->id())
        ->where('type', '<>', '0')
        ->whereNotIn('id', $followingIds)
        ->inRandomOrder()
        ->take(12)
        ->get();

    // Recompute placements for filtered set
    $placements = $suggestedUsers->mapWithKeys(
        fn($su) => [$su->id => $rankToPosition->get($su->rank)]
    )->toArray();

    // Primary game per suggested user: most-frequently-participated game
    $userIds = $suggestedUsers->pluck('id');
    $participantRows = \App\Models\Participant::query()
        ->whereIn('participant_id', $userIds)
        ->where('participant_type', 'App\\Models\\User')
        ->with('competition')
        ->get()
        ->groupBy('participant_id');

    $primaryGames = $userIds->mapWithKeys(function ($uid) use ($participantRows) {
        $parts = $participantRows->get($uid, collect());
        $gameId = $parts
            ->groupBy(fn($p) => $p->competition?->game_id)
            ->filter(fn($g, $k) => !is_null($k))
            ->map->count()
            ->sortDesc()
            ->keys()
            ->first();
        $game = $gameId ? \App\Models\Game::find($gameId) : null;
        return [$uid => $game?->name];
    })->toArray();

    return view('frontend.dashboard.suggested-users', [
        'user'            => auth()->user(),
        'myCompetitions'  => $myCompetitions,
        'myParticipation' => $myParticipation,
        'suggestions'     => $suggestions,
        'posts'           => $posts,
        'players'         => $presentable,
        'suggestedUsers'  => $suggestedUsers,
        'followingIds'    => $followingIds,
        'placements'      => $placements,
        'primaryGames'    => $primaryGames,
    ]);})->middleware('auth')->name('dashboard.suggested-users');

// Onboarding after register: favorite games → players to follow → done
Route::middleware('auth')->prefix('onboarding')->name('onboarding.')->group(function () {
    Route::get('/', [App\Http\Controllers\OnboardingController::class, 'start'])->name('start');
    Route::get('/games', [App\Http\Controllers\OnboardingController::class, 'games'])->name('games');
    Route::post('/games', [App\Http\Controllers\OnboardingController::class, 'storeGames'])->name('games.store');
    Route::get('/players', [App\Http\Controllers\OnboardingController::class, 'players'])->name('players');
    Route::get('/done', [App\Http\Controllers\OnboardingController::class, 'done'])->name('done');
});


// FAQ Pages
Route::prefix('/faq')->group(function () {
    Route::get('/category/{slug}', ['as' => 'faq.category', 'uses' => 'App\Http\Controllers\Frontend\FAQController@category']); // FAQ Category
    Route::get('/', ['as' => 'faq', 'uses' => 'App\Http\Controllers\Frontend\FAQController@index']); // FAQ List
    Route::post('/', ['as' => 'faq.ajax', 'uses' => 'App\Http\Controllers\Frontend\FAQController@ajax']); // FAQ List Ajax Pagination and Search
    Route::get('/create', ['as' => 'faq.create', 'uses' => 'App\Http\Controllers\Frontend\FAQController@userQuestions']); // Create and show User FAQ
    Route::post('/create', ['as' => 'faq.store', 'uses' => 'App\Http\Controllers\Frontend\FAQController@storeQuestion']); // Storing FAQ Question
    Route::get('/{slug}', ['as' => 'faq.single', 'uses' => 'App\Http\Controllers\Frontend\FAQController@single']); // Single FAQ
});

// Rules Page
Route::prefix('/rules')->group(function () {
    Route::get('/', ['as' => 'rules', 'uses' => 'App\Http\Controllers\Frontend\RuleController@index']); // Rules
    Route::post('/', ['as' => 'rules.ajax', 'uses' => 'App\Http\Controllers\Frontend\RuleController@ajax']); // Rules Ajax Pagination and Search
    Route::get('/{slug}', ['as' => 'rules.single', 'uses' => 'App\Http\Controllers\Frontend\RuleController@single']); // Single Rule
});

// Tournaments
Route::prefix('/tournaments')->group(function () {
  //  Route::get('/', ['as' => 'competitions', 'uses' => 'App\Http\Controllers\Frontend\CompetitionController@index']); // Tournament List
    Route::get('/', [CompetitionController::class, 'index'])->name('competitions');
    Route::post('/', [CompetitionController::class, 'ajaxSearch'])->name('competitions.ajax');

});
// Rankings
Route::prefix('/rankings')->group(function () {
    Route::get('/', [RankingController::class, 'index'])->name('rankings');
    Route::post('/', [RankingController::class, 'ajaxSearch'])->name('rankings.ajax');

});
Route::prefix('/moderators')->group(function () {
    Route::get('/', ['as' => 'moderators', 'uses' => 'App\Http\Controllers\Frontend\ModeratorController@index']); // Ranking List
    Route::post('/', ['as' => 'moderators.ajax', 'uses' => 'App\Http\Controllers\Frontend\ModeratorController@ajaxSearch']); // Ranking List Ajax Pagination and Search
});

// Single Tournament
Route::prefix('/t')->group(function () {
    Route::prefix('/AT{id}')->group(function () {
        //Short link (Redirect rule)
        Route::get('/', function ($id) {
            $competition = Competition::firstWhere(['id' => $id]);
            if (is_null($competition)) {
                return abort(404);
            } else {
                return redirect()->to($competition->url());
            }
        })->name('competitions.show');

        //Iframe HTML Response
        Route::get('/iframe', ['as' => 'competitions.single.iframe', 'uses' => 'App\Http\Controllers\Frontend\CompetitionController@iframe']);

        //Single Tournament Action Handler
        Route::post('/action', [CompetitionController::class, 'actionHandler'])->name('competitions.single.action');
        Route::post('/platform-id-check', [CompetitionController::class, 'checkPlatformId'])->name('competitions.single.platform-id-check');

    });

    Route::get('/at{id}', [CompetitionController::class, 'singleById'])
        ->name('competitions.show.lowercase');

    // Single Tournament
    Route::prefix('/{slug}')->group(function () {
        Route::get('/', [CompetitionController::class, 'single'])->name('competitions.single');

    });
});

// Games
Route::prefix('/g')->group(function () {
    Route::get('/{slug}', ['as' => 'games.single', 'uses' => 'App\Http\Controllers\Frontend\GameController@single']); // Single Game
    Route::get('/{slug}/players', ['as' => 'games.single.players', 'uses' => 'App\Http\Controllers\Frontend\GameController@players']); // Game Best Players
});

Route::prefix('/search')->group(function () {
    Route::get('/', function(\Illuminate\Http\Request $request) {
        $s = trim($request->get('s', ''));
        if ($s) return redirect()->route('search', ['slug' => $s]);
        return app(\App\Http\Controllers\Frontend\SearchController::class)->index($request, '');
    })->name('search.index');
    Route::get('/{slug}', [SearchController::class,"index" ])->name("search");
});

// Tags
Route::prefix('/tag')->group(function () {
    Route::get('/{slug}', [TagController::class, 'index'])->name('tag');

});


// User Profile
Route::prefix('/u')->group(function () {
    Route::get('/{username}', [ProfileController::class, 'index'])->name('users.profile');
    Route::post('/{id}/action', [ProfileController::class, 'actionHandler'])->name('users.profile.action');

    Route::get('block/{user}', [BlockController::class, 'block'])->name('block.user')->middleware(['auth']);
    Route::get('unblock/{user}', [BlockController::class, 'unblock'])->name('unblock.user')->middleware(['auth']);

});

// Blog
Route::prefix('/blog')->group(function () {
    Route::get('/', ['as' => 'blog', 'uses' => 'App\Http\Controllers\Frontend\BlogController@index']); // Blog Page
    Route::get('/videos', [BlogController::class, 'videos'])->name('blog.videos'); // All video posts
    Route::get('/{slug}/comments', ['as' => 'blog.single.comments', 'uses' => 'App\Http\Controllers\Frontend\BlogController@comments']); // Post Get Comments
    Route::get('/delete/{commentId}', [BlogController::class, 'deleteComment'])->name('blog.single.comment.delete');

    Route::post('/{slug}/comments', ['as' => 'blog.single.comments.new', 'uses' => 'App\Http\Controllers\Frontend\BlogController@newComment'])->middleware(['auth']); // Post New Comment
    Route::get('/{slug}', [BlogController::class, 'single'])->name('blog.single');
    Route::get('/category/{slug}', [BlogController::class, 'category'])->name('blog.category');

});

// Gateway Callback
Route::any('/callback/{payment_id}', ['as' => 'gateway.callback', 'uses' => 'App\Http\Controllers\Frontend\CallbackController@index']); // Callback From Gateway

//Social Logins
Route::prefix('/login')->middleware('guest')->group(function () {
    //Confirm Login
    Route::get('/confirm', ['as' => 'login.confirm', 'uses' => 'App\Http\Controllers\Auth\LoginController@showConfirmLogin']);

    Route::post('/confirm', ['as' => 'login.confirm.submit', 'uses' => 'App\Http\Controllers\Auth\LoginController@confirmLogin'])->middleware('throttle:5,1');
    //Google
    Route::any('/google', ['as' => 'login.google', 'uses' => 'App\Http\Controllers\Auth\LoginController@redirectToGoogle']);
    Route::any('/google/callback', ['as' => 'login.google.callback', 'uses' => 'App\Http\Controllers\Auth\LoginController@handleGoogleCallback']);
    //Facebook
    Route::any('/facebook', ['as' => 'login.facebook', 'uses' => 'App\Http\Controllers\Auth\LoginController@redirectToFacebook']);
    Route::any('/facebook/callback', ['as' => 'login.facebook.callback', 'uses' => 'App\Http\Controllers\Auth\LoginController@handleFacebookCallback']);
    //Discord
    Route::any('/discord', ['as' => 'login.discord', 'uses' => 'App\Http\Controllers\Auth\LoginController@redirectToDiscord']);
    Route::any('/discord/callback', ['as' => 'login.discord.callback', 'uses' => 'App\Http\Controllers\Auth\LoginController@handleDiscordCallback']);
});

//ورود اجباری
////
Route::group(['middleware' => ['auth']], function () {
    // Private Storage
    Route::get('/private/{user_id}/{file_name}', ['as' => 'storage.private', 'uses' => 'App\Http\Controllers\PrivateStorageController@index']);
    Route::get('/chat-media/{message}/{variant}', ['as' => 'chat.media', 'uses' => 'App\Http\Controllers\api\ChatController@media'])->where('variant', 'original|preview'); // Authenticated chat attachments
    Route::get('/chats', ['as' => 'chats', 'uses' => 'App\Http\Controllers\Frontend\ChatController@index']); // Chat Page

    //Route::get('/chat',['as'=>'users.chat' , 'uses'=>'App\Http\Controllers\api\ChatController@index']); // سین پیام ها
    // API For Authenticated Users
    Route::prefix('api')->group(function () {
        //Make Payments
        Route::prefix('/pay')->group(function () {
            Route::any('/', [WalletController::class, 'pay'])->name('api.pay');

            Route::prefix('/{order_id}/')->group(function () {
                Route::any('/complete', [WalletController::class, 'rePayAction'])->name('api.pay.orders');// تکمیل مجددا پرداخت
            });
        });


        Route::any('/reportcomment', [App\Http\Controllers\Frontend\BlogController::class, 'reportComment'])->name('web.report.comment');






        //Route::any('/getBalance', [ 'as' => 'api.user.balance', 'uses' => 'App\Http\Controllers\api\walletController@getBalance']); // دریافت موجودی کاربر

        // Likes ,Follow ,Rate ,Vote & ...
        Route::any('/save', [App\Http\Controllers\api\LikeController::class, 'save'])->name('api.save'); // لایک
        Route::any('/vote', [App\Http\Controllers\api\LikeController::class, 'vote'])->name('api.vote'); // نظردهی
        Route::any('/rate', [App\Http\Controllers\api\LikeController::class, 'rate'])->name('api.rate'); // امتیازدهی
        Route::get('/competition-rating/pending', [App\Http\Controllers\api\CompetitionRatingController::class, 'pending'])->name('api.competition-rating.pending'); // مسابقه در انتظار امتیاز
        Route::post('/competition-rating', [App\Http\Controllers\api\CompetitionRatingController::class, 'store'])->name('api.competition-rating.store'); // ثبت امتیاز مسابقه
        Route::any('/toggleLike', [App\Http\Controllers\api\LikeController::class, 'toggleLike'])->name('api.toggleLike'); // لایک
        Route::any('/toggleDislike', [App\Http\Controllers\api\LikeController::class, 'toggleDislike'])->name('api.toggleDislike'); // دیسلایک
        Route::any('/toggleFollow', [App\Http\Controllers\api\LikeController::class, 'toggleFollow'])->name('api.toggleFollow'); // فالو ، آنفالو
        Route::any('/unfollow', [App\Http\Controllers\api\LikeController::class, 'unfollow'])->name('api.unfollow'); // آنفالو
        Route::post('/repost', [App\Http\Controllers\api\LikeController::class, 'repost'])->name('api.repost'); // بازنشر

        //Route::any('/follow/{username}', [ 'as' => 'api.follow', 'uses' => 'App\Http\Controllers\api\FollowController@index']);
        Route::prefix('/chat')->group(function () { // چت کاربران
            Route::any('/list', ['as' => 'api.chat.chatList', 'uses' => 'App\Http\Controllers\api\ChatController@chatList']); // دریافت لیست چت ها
            Route::any('/sendMessage', ['as' => 'api.chat.sendMessage', 'uses' => 'App\Http\Controllers\api\ChatController@sendMessage']); // ارسال پیام
            Route::any('/fetchMessages', ['as' => 'api.chat.fetchMessages', 'uses' => 'App\Http\Controllers\api\ChatController@fetchMessages']); // دریافت پیام ها
            Route::any('/deleteMessage', ['as' => 'api.chat.deleteMessage', 'uses' => 'App\Http\Controllers\api\ChatController@deleteMessage']); // دریافت پیام ها
            Route::any('/seenMessage', ['as' => 'api.chat.seenMessage', 'uses' => 'App\Http\Controllers\api\ChatController@seenMessage']); // سین پیام ها
            Route::any('/archive', ['as' => 'api.chat.archive', 'uses' => 'App\Http\Controllers\api\ChatController@archiveAction']); //آرشیو چت ها
            Route::any('/create/{id}', ['as' => 'api.chat.create', 'uses' => 'App\Http\Controllers\api\ChatController@createChat']);
        });
    });

    Route::prefix('/tournament')->group(function () {
        Route::prefix('/{unique_id}')->group(function () {
            Route::get('/participate', ['as' => 'single.tournament.participation', 'uses' => 'App\Http\Controllers\Frontend\CompetitionController@participate']); //صفحه شرکت در مسابقه
        });
    });
});

Route::get('/about-us',[\App\Http\Controllers\Frontend\PageController::class,'about'])->name('about');
Route::get('/contact-us',[\App\Http\Controllers\Frontend\PageController::class,'contact'])->name('contact');
Route::get('/tariffs',[\App\Http\Controllers\Frontend\PageController::class,'tariffs'])->name('tariffs');
Route::get('/@{username}', [UserProfileController::class, 'show'])->middleware('auth')->name('dashboard.user.profile'); // User Profile (new design)

Route::get('/{slug}', ['as' => 'pages', 'uses' => 'App\Http\Controllers\Frontend\PageController@index']); // مشاهده برگه

Route::get('r/{code}', ['as' => 'short.link', 'uses' => 'App\Http\Controllers\ShortLinkController@index']); // Short Links Redirection
