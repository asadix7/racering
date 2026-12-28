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
Route::get('/refresh-captcha', function () {
    return response()->json(['captcha' => captcha_src('flat')]);
});
Route::get('/dev-login/{id}', function ($id) {
    if (!app()->isLocal()) abort(404);
    $user = \App\Models\User::findOrFail($id);
    auth()->login($user, true);
    return redirect('/tournaments');
});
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
Route::get('/dashboard/teams', [\App\Http\Controllers\Dashboard\TeamDashboardController::class, 'index'])->middleware('auth')->name('dashboard.teams.index');
Route::post('/dashboard/teams/{publicId}/dissolve', [\App\Http\Controllers\Dashboard\TeamDashboardController::class, 'dissolve'])->middleware(['auth','throttle:10,1'])->name('dashboard.teams.dissolve');
Route::get('/dashboard/teams/followed', [\App\Http\Controllers\Dashboard\FollowedTeamsController::class, 'index'])->middleware('auth')->name('dashboard.teams.followed');
Route::get('/dashboard/teams/create', [\App\Http\Controllers\Dashboard\TeamWriteController::class, 'create'])->middleware('auth')->name('dashboard.teams.create');
Route::post('/dashboard/teams/preflight', [\App\Http\Controllers\Dashboard\TeamWriteController::class, 'preflight'])->middleware(['auth', 'throttle:30,1'])->name('dashboard.teams.preflight');
Route::post('/dashboard/teams', [\App\Http\Controllers\Dashboard\TeamWriteController::class, 'store'])->middleware('auth')->name('dashboard.teams.store');
Route::get('/dashboard/teams/{publicId}/edit', [\App\Http\Controllers\Dashboard\TeamWriteController::class, 'edit'])->middleware('auth')->name('dashboard.teams.edit');
Route::patch('/dashboard/teams/{publicId}', [\App\Http\Controllers\Dashboard\TeamWriteController::class, 'update'])->middleware('auth')->name('dashboard.teams.update');
Route::get('/dashboard/teams/membership', [\App\Http\Controllers\Dashboard\TeamMembershipController::class, 'index'])->middleware('auth')->name('dashboard.teams.membership.index');
Route::post('/dashboard/teams/membership/invite', [\App\Http\Controllers\Dashboard\TeamMembershipController::class, 'invite'])->middleware('auth')->name('dashboard.teams.membership.invite');
Route::post('/dashboard/teams/membership/resolve', [\App\Http\Controllers\Dashboard\TeamMembershipController::class, 'resolve'])->middleware('auth')->name('dashboard.teams.membership.resolve');
Route::post('/dashboard/teams/membership/leave', [\App\Http\Controllers\Dashboard\TeamMembershipController::class, 'leave'])->middleware('auth')->name('dashboard.teams.membership.leave');
Route::post('/dashboard/teams/membership/kick', [\App\Http\Controllers\Dashboard\TeamMembershipController::class, 'kick'])->middleware('auth')->name('dashboard.teams.membership.kick');
Route::post('/dashboard/teams/membership/configure', [\App\Http\Controllers\Dashboard\TeamMembershipController::class, 'configure'])->middleware('auth')->name('dashboard.teams.membership.configure');
Route::post('/dashboard/teams/membership/join', [\App\Http\Controllers\Dashboard\TeamMembershipController::class, 'join'])->middleware('auth')->name('dashboard.teams.membership.join');
Route::post('/dashboard/teams/membership/creation-resolve', [\App\Http\Controllers\Dashboard\TeamMembershipController::class, 'resolveCreation'])->middleware('auth')->name('dashboard.teams.membership.resolveCreation');
Route::get('/dashboard/teams/competitions/{competitionId}/registration', [\App\Http\Controllers\Dashboard\TeamCompetitionEnrollmentController::class, 'show'])->middleware('auth')->whereNumber('competitionId')->name('dashboard.teams.competitions.registration');

Route::post('/dashboard/teams/competitions/{competitionId}/registration', [\App\Http\Controllers\Dashboard\TeamCompetitionEnrollmentController::class, 'submit'])->middleware(['auth', 'throttle:30,1'])->whereNumber('competitionId')->name('dashboard.teams.competitions.registration.submit');

Route::get('/dashboard/teams/competitions', [\App\Http\Controllers\Dashboard\TeamCompetitionOperationsController::class, 'index'])->middleware('auth')->name('dashboard.teams.competitions.index');
Route::get('/dashboard/teams/competitions/{competitionId}/operations', [\App\Http\Controllers\Dashboard\TeamCompetitionOperationsController::class, 'show'])->middleware('auth')->whereNumber('competitionId')->name('dashboard.teams.competitions.operations');
Route::post('/dashboard/teams/competitions/{competitionId}/operations', [\App\Http\Controllers\Dashboard\TeamCompetitionOperationsController::class, 'update'])->middleware(['auth','throttle:30,1'])->whereNumber('competitionId')->name('dashboard.teams.competitions.operations.update');

// Team match operations are protected by authentication and domain authorization.
Route::get('/dashboard/teams/match-operations/{kind}/{id}', [\App\Http\Controllers\Dashboard\TeamMatchController::class, 'show'])->middleware('auth')->name('dashboard.teams.match-operations.show');
Route::post('/dashboard/teams/match-operations/{kind}/{id}', [\App\Http\Controllers\Dashboard\TeamMatchController::class, 'update'])->middleware('auth')->name('dashboard.teams.match-operations.update');
// Financial domain operations: authenticated web session, CSRF and per-operation authorization.
Route::middleware(['auth', 'throttle:30,1'])->prefix('/dashboard/teams/finance')->name('dashboard.teams.finance.')->group(function () {
    Route::get('/wallet/{publicId}/withdrawals', [\App\Http\Controllers\Dashboard\TeamWalletWithdrawalController::class, 'index'])->name('wallet.withdrawals');
    Route::post('/wallet/{publicId}/withdrawals', [\App\Http\Controllers\Dashboard\TeamWalletWithdrawalController::class, 'store'])->name('wallet.withdrawals.store');
    Route::get('/wallet/{publicId}/transactions', [\App\Http\Controllers\Dashboard\TeamWalletTransactionsController::class, 'index'])->name('wallet.transactions');
    Route::get('/wallet/{publicId}/dashboard', [\App\Http\Controllers\Dashboard\TeamWalletDashboardController::class, 'show'])->name('wallet.dashboard');
    Route::get('/wallet/{publicId}', [\App\Http\Controllers\Dashboard\TeamFinanceController::class, 'wallet'])->name('wallet');
    Route::post('/membership/{publicId}/{operation}', [\App\Http\Controllers\Dashboard\TeamFinanceController::class, 'membership'])
        ->whereIn('operation', ['tariff', 'join', 'renew', 'approve', 'accept', 'refund'])->name('membership');
    Route::post('/withdrawal/{publicId}/{operation}', [\App\Http\Controllers\Dashboard\TeamFinanceController::class, 'withdrawal'])
        ->whereIn('operation', ['request', 'approve', 'reject', 'settle'])->name('withdrawal');
    Route::post('/competition/{competitionId}/{operation}', [\App\Http\Controllers\Dashboard\TeamFinanceController::class, 'competition'])
        ->whereNumber('competitionId')->whereIn('operation', ['register', 'withdraw', 'fund-awards', 'award', 'cancel', 'settle', 'settle-revenue'])->name('competition');
    Route::post('/gateway/quote/{competitionId}', [\App\Http\Controllers\Dashboard\TeamFinanceController::class, 'gatewayQuote'])
        ->whereNumber('competitionId')->name('gateway.quote');
    Route::post('/gateway/pay/{intentId}', [\App\Http\Controllers\Dashboard\TeamFinanceController::class, 'gatewayPay'])
        ->whereUuid('intentId')->name('gateway.pay');
    Route::post('/gateway/complete/{intentId}', [\App\Http\Controllers\Dashboard\TeamFinanceController::class, 'gatewayComplete'])
        ->whereUuid('intentId')->name('gateway.complete');
    Route::post('/dissolve/{publicId}', [\App\Http\Controllers\Dashboard\TeamFinanceController::class, 'dissolve'])->name('dissolve');
});
Route::get('/dashboard/teams/captains', [\App\Http\Controllers\Dashboard\TeamCaptainController::class, 'index'])->middleware('auth')->name('dashboard.teams.captains.index');
Route::post('/dashboard/teams/captains', [\App\Http\Controllers\Dashboard\TeamCaptainController::class, 'update'])->middleware('auth')->name('dashboard.teams.captains.update');
Route::get('/dashboard/teams/transfer', [\App\Http\Controllers\Dashboard\TeamTransferController::class, 'index'])->middleware('auth')->name('dashboard.teams.transfer.index');
Route::post('/dashboard/teams/transfer/issue', [\App\Http\Controllers\Dashboard\TeamTransferController::class, 'issue'])->middleware('auth')->name('dashboard.teams.transfer.issue');
Route::post('/dashboard/teams/transfer/confirm', [\App\Http\Controllers\Dashboard\TeamTransferController::class, 'confirm'])->middleware('auth')->name('dashboard.teams.transfer.confirm');
Route::get('/dashboard/teams/ownership', [\App\Http\Controllers\Dashboard\TeamOwnershipController::class, 'index'])->middleware('auth')->name('dashboard.teams.ownership.index');
Route::post('/dashboard/teams/ownership/issue', [\App\Http\Controllers\Dashboard\TeamOwnershipController::class, 'issue'])->middleware('auth')->name('dashboard.teams.ownership.issue');
Route::post('/dashboard/teams/ownership/confirm', [\App\Http\Controllers\Dashboard\TeamOwnershipController::class, 'confirm'])->middleware('auth')->name('dashboard.teams.ownership.confirm');
Route::post('/dashboard/teams/ownership/reject', [\App\Http\Controllers\Dashboard\TeamOwnershipController::class, 'reject'])->middleware('auth')->name('dashboard.teams.ownership.reject');
Route::get('/teams', [\App\Http\Controllers\Frontend\PublicTeamController::class, 'index'])->name('teams.public.index');
Route::get('/teams/rankings', [\App\Http\Controllers\Frontend\TeamRankingsController::class, 'index'])->name('teams.public.rankings');
Route::get('/teams/compare', [\App\Http\Controllers\Frontend\TeamComparisonController::class, 'index'])->name('teams.public.compare');
Route::get('/teams/search', [\App\Http\Controllers\Frontend\TeamComparisonController::class, 'search'])->middleware('throttle:60,1')->name('teams.public.search');
Route::get('/teams/{publicId}', [\App\Http\Controllers\Frontend\PublicTeamController::class, 'show'])->name('teams.public.show');
Route::post('/teams/{publicId}/follow', [\App\Http\Controllers\Frontend\TeamFollowController::class, 'store'])->middleware(['auth', 'throttle:30,1'])->name('teams.public.follow');

Route::get('/dashboard/teams/content', [\App\Http\Controllers\Dashboard\TeamContentController::class, 'index'])->middleware('auth')->name('dashboard.teams.content.index');
Route::post('/dashboard/teams/content/publish', [\App\Http\Controllers\Dashboard\TeamContentController::class, 'publish'])->middleware('auth')->name('dashboard.teams.content.publish');
Route::post('/dashboard/teams/content/remove', [\App\Http\Controllers\Dashboard\TeamContentController::class, 'remove'])->middleware('auth')->name('dashboard.teams.content.remove');
Route::post('/dashboard/teams/content/grant', [\App\Http\Controllers\Dashboard\TeamContentController::class, 'grant'])->middleware('auth')->name('dashboard.teams.content.grant');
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
    Route::get('/identity-media/{identity}/{variant}', [\App\Http\Controllers\PrivateStorageController::class, 'identity'])
        ->where('variant', 'original|thumb')->name('identity.media');
    // Private Storage
    Route::get('/private/{user_id}/{file_name}', ['as' => 'storage.private', 'uses' => 'App\Http\Controllers\PrivateStorageController@index']);
    Route::get('/chat-media/{message}/{variant}', ['as' => 'chat.media', 'uses' => 'App\Http\Controllers\api\ChatController@media'])->where('variant', 'original|preview'); // Authenticated chat attachments
    Route::get('/chats', ['as' => 'chats', 'uses' => 'App\Http\Controllers\Frontend\ChatController@index']); // Chat Page

    //Route::get('/chat',['as'=>'users.chat' , 'uses'=>'App\Http\Controllers\api\ChatController@index']); // سین پیام ها
    // API For Authenticated Users
    Route::prefix('api')->group(function () {
        //Make Payments
        Route::prefix('/pay')->group(function () {
            Route::post('/', [WalletController::class, 'pay'])->name('api.pay');

            Route::prefix('/{order_id}/')->group(function () {
                Route::post('/complete', [WalletController::class, 'rePayAction'])->name('api.pay.orders');// تکمیل مجددا پرداخت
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
            Route::get('/search', [\App\Http\Controllers\api\ChatController::class, 'search'])->middleware('throttle:60,1')->name('api.chat.search');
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
