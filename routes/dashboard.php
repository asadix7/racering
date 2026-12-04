<?php


use App\Http\Controllers\Dashboard\CompetitionController;
use App\Http\Controllers\Dashboard\CompetitionCouponController;
use App\Http\Controllers\Dashboard\ComplaintController;
use App\Http\Controllers\Dashboard\FollowingController;
use App\Http\Controllers\Dashboard\HeadToHeadController;
use App\Http\Controllers\Dashboard\MatchesController;
use App\Http\Controllers\Dashboard\NotificationController;
use App\Http\Controllers\Dashboard\PaymentsController;
use App\Http\Controllers\Dashboard\ProController;
use App\Http\Controllers\Dashboard\UserBansController;
use App\Http\Controllers\Dashboard\WalletController;
use App\Http\Controllers\Profile\BlockController;
use Illuminate\Support\Facades\Route;

//ورود اجباری
////



Route::get('/head-to-head/players', [HeadToHeadController::class, 'search'])->name('dashboard.head-to-head.players');
Route::get('/head-to-head', [HeadToHeadController::class, 'show'])->name('dashboard.head-to-head');

Route::get('/checkout/request/{user}', [\App\Http\Controllers\Dashboard\CheckoutController::class, 'checkoutRequest'])->name('dashboard.users.checkout.request');

Route::patch('/status', ['as' => 'dashboard.status.update', 'uses' => 'App\Http\Controllers\Dashboard\SettingController@updateStatus']); // Update User Status
Route::get('/block/list', [BlockController::class, 'myBlockList'])->name('dashboard.block.list');

Route::prefix('/awards')->group(function () {
    Route::get('/', ['as' => 'dashboard.awards', 'uses' => 'App\Http\Controllers\Dashboard\AwardsController@myAwards']); // My Awards
    Route::get('/ajax', ['as' => 'dashboard.awards.ajax', 'uses' => 'App\Http\Controllers\Dashboard\AwardsController@ajaxAwards']); // Ajax Pagination
});

Route::prefix('/notifications')->group(function () {
    Route::get('/', ['as' => 'dashboard.notifications', 'uses' => 'App\Http\Controllers\Dashboard\NotificationController@myNotifications']); // Show My Notifications Page
    Route::match(['get', 'post'], '/readAll', ['as' => 'dashboard.notifications.readAll', 'uses' => 'App\Http\Controllers\Dashboard\NotificationController@readAll']); // Read all notifications
    Route::get('/ajax', [NotificationController::class, 'ajaxNotifications'])->name('dashboard.notifications.ajax');
    Route::get('/menu', [NotificationController::class, 'menuNotifications'])->name('dashboard.notifications.menu');

    Route::patch('/mark', ['as' => 'dashboard.notifications.mark', 'uses' => 'App\Http\Controllers\Dashboard\NotificationController@markAsRead']); // Mark Notifications as Read
    Route::post('/followRequestResponse', [NotificationController::class, 'followRequestResponse'])->name('dashboard.notifications.followRequestResponse'); // Accept or Deny Follow Request
    Route::post('/inviteResponse', ['as' => 'dashboard.notifications.inviteResponse', 'uses' => 'App\Http\Controllers\Dashboard\NotificationController@inviteResponse']); // Accept or Deny Invite Request
    Route::post('/adminInviteResponse', ['as' => 'dashboard.notifications.adminInviteResponse', 'uses' => 'App\Http\Controllers\Dashboard\NotificationController@adminInviteResponse']); // Accept or Deny competition admin invite
});

Route::post('/push/subscribe', [\App\Http\Controllers\Dashboard\PushSubscriptionController::class, 'store'])->name('dashboard.push.subscribe');
Route::post('/push/unsubscribe', [\App\Http\Controllers\Dashboard\PushSubscriptionController::class, 'destroy'])->name('dashboard.push.unsubscribe');

Route::get('/wallet', [WalletController::class, 'myWallet'])->name('dashboard.wallet');

Route::get('/checkoff', [WalletController::class, 'checkoff'])->name('dashboard.checkoff');

Route::get('/remove-off', ['as' => 'dashboard.checkoff.remove', 'uses' => 'App\Http\Controllers\Dashboard\WalletController@destroy']); // Update Account Password

Route::prefix('/followings')->group(function () {
    Route::get('/', [FollowingController::class, 'myFollowingUsers'])->name('dashboard.followings');
    Route::get('/ajax', [FollowingController::class, 'ajaxFollowingUsers'])->name('dashboard.followings.ajax');
    Route::post('/remove-follower', [FollowingController::class, 'removeFollower'])->name('dashboard.followers.remove');
});


Route::prefix('/ban-users')->group(function () {
    Route::get('/', [UserBansController::class, 'myBanUsers'])->name('dashboard.banUsers');
    Route::get('/delete/{id}', [UserBansController::class, 'removeBan'])->name('dashboard.removeBan');
    Route::get('/ajax', [UserBansController::class, 'ajaxBanUsers'])->name('dashboard.banUsers.ajax');
});




Route::prefix('/payments')->group(function () {
    Route::get('/', [PaymentsController::class, 'myPayments'])->name('dashboard.payments');
    Route::get('/walletTransactions', [PaymentsController::class, 'myWalletTransactions'])
                                        ->name('dashboard.WalletTransactions');
    Route::get('/checkouts', [PaymentsController::class, 'myCheckouts'])
        ->name('dashboard.checkouts');

    Route::get('/ajax', [PaymentsController::class, 'ajaxMyPayments'])->name('dashboard.payments.ajax');

    // Ajax My Payments
    Route::post('/check', [PaymentsController::class, 'withdrawRequest'])->name('dashboard.payments.check');
    Route::post('/checkAddGift', [PaymentsController::class, 'withdrawGiftRequest'])->name('dashboard.payments.checkAddGift');
    Route::post('/checkopt', [PaymentsController::class, 'checkotp'])->name('dashboard.payments.check.otp');
    Route::get('/cancelWithdraws', [PaymentsController::class, 'cancelWithdraws'])->name('dashboard.payments.cancelWithdraws');

});

Route::prefix('settings')->group(function () {
    Route::get('/', ['as' => 'dashboard.settings', 'uses' => 'App\Http\Controllers\Dashboard\SettingController@settings']); // Show All Setting Options
    Route::any('/games', ['as' => 'dashboard.usergames', 'uses' => 'App\Http\Controllers\Dashboard\SettingController@games']); // Show All Setting Options
    Route::post('/update', ['as' => 'dashboard.settings.account.update', 'uses' => 'App\Http\Controllers\Dashboard\SettingController@updateSettings']); // Update Account Settings
    Route::post('/updateUsernameGames', ['as' => 'dashboard.settings.account.updateUsernameGames', 'uses' => 'App\Http\Controllers\Dashboard\SettingController@updateUsernameGames']); // Update Account Settings
    Route::post('/identify', ['as' => 'dashboard.settings.identify', 'uses' => 'App\Http\Controllers\Dashboard\SettingController@identify']); // Identify Request
    Route::post('/update-password', ['as' => 'dashboard.settings.password.update', 'uses' => 'App\Http\Controllers\Dashboard\SettingController@resetPassword']); // Update Account Password
    Route::post('/verify-data', ['as' => 'dashboard.settings.verify.data', 'uses' => 'App\Http\Controllers\Dashboard\SettingController@verifyData']); // Update Account Password
    Route::get('/set-token/{type}', ['as' => 'dashboard.settings.set.token', 'uses' => 'App\Http\Controllers\Dashboard\SettingController@setToken']); // Update Account Password
    Route::post('/verify-token', ['as' => 'dashboard.settings.token', 'uses' => 'App\Http\Controllers\Dashboard\SettingController@verifyToken']); // Update Account Password
    Route::post('/deactivateAccount', ['as' => 'dashboard.settings.deactivateAccount', 'uses' => 'App\Http\Controllers\Dashboard\SettingController@deactivateAccount']); // Update Account Password
});


Route::prefix('/matches')
 /*   ->middleware('check.participant.isBan')*/
    ->group(function () {
        Route::get('/', [MatchesController::class, 'myMatches'])->name('dashboard.matches')
            ->setDefaults(['roleLabel'=> 'لیست برنامه بازی ها','isMenu'=> false,'isParent'=> false]);

        Route::get('/ajax', [MatchesController::class, 'ajaxMyMatches'])->name('dashboard.matches.ajax');
        Route::get('/pending-time-offer', [MatchesController::class, 'pendingTimeOffer'])->name('dashboard.matches.pendingTimeOffer');
        Route::post('/respond', [MatchesController::class, 'respond'])->name('dashboard.matches.respond');
        Route::post('/{competition_id}', [MatchesController::class, 'actionHandler'])
            ->middleware(["check.participant.isBan"])
            ->name('dashboard.matches.action');
    });

Route::prefix('/tickets')->group(function () {
    Route::get('/', ['as' => 'dashboard.tickets', 'uses' => 'App\Http\Controllers\Dashboard\TicketController@myTickets']); // Manage my Tickets
    Route::get('/ajax', ['as' => 'dashboard.tickets.ajax', 'uses' => 'App\Http\Controllers\Dashboard\TicketController@ajaxTickets']); // Ajax Search , Filter & Pagination ...
    Route::get('/create', ['as' => 'dashboard.tickets.create', 'uses' => 'App\Http\Controllers\Dashboard\TicketController@createTickets']); // Create new Ticket
    Route::post('/store', ['as' => 'dashboard.tickets.store', 'uses' => 'App\Http\Controllers\Dashboard\TicketController@storeTickets']); // Store new Ticket
    Route::get('/{ticket_id}', ['as' => 'dashboard.tickets.show', 'uses' => 'App\Http\Controllers\Dashboard\TicketController@showTicket']); // Show Ticket Messages
    Route::delete('/{ticket_id}', ['as' => 'dashboard.tickets.delete', 'uses' => 'App\Http\Controllers\Dashboard\TicketController@deleteTicket']); // Delete my Ticket
    Route::post('/{ticket_id}', ['as' => 'dashboard.tickets.reply', 'uses' => 'App\Http\Controllers\Dashboard\TicketController@replyTicket']); // Ticket Store Reply Message
});

Route::prefix('/complaint')->group(function () {
    Route::get('/', [ComplaintController::class, 'myComplaints'])->name('dashboard.complaints')
        ->setDefaults(['roleLabel'=> ' لیست شکایات','isMenu'=> true,'isParent'=> true]);
    Route::get('/ajax', [ComplaintController::class, 'ajaxList'])->name('dashboard.complaints.ajax');
    Route::get('/{complaint_id}', [ComplaintController::class, 'show'])->name('dashboard.complaints.show')
        ->setDefaults(['roleLabel'=> ' مشاهده شکایت','isMenu'=> true,'isParent'=> false]);
    Route::post('/{complaint_id}', [ComplaintController::class, 'reply'])->name('dashboard.complaints.reply')
        ->setDefaults(['roleLabel'=> ' تغییر وضعیت شکایت','isMenu'=> true,'isParent'=> false]);
});

Route::prefix('/competitionCoupon')->group(function () {
    Route::get('/', [CompetitionCouponController::class, 'list'])->name('dashboard.competitionCoupon.list');
    Route::get('/add', [CompetitionCouponController::class, 'add'])->name('dashboard.competitionCoupon.add');
    Route::post('/add', [CompetitionCouponController::class, 'store'])->name('dashboard.competitionCoupon.add');
    Route::get('/ajax', [CompetitionCouponController::class, 'ajaxList'])->name('dashboard.competitionCoupon.ajax');
    Route::get('/{id}', [CompetitionCouponController::class, 'delete'])->name('dashboard.competitionCoupon.delete');
});


Route::prefix('/tournaments')
    ->middleware([
        "auth",
        'check.system.status',
        ])
    ->group(function () {

        Route::get('/', [CompetitionController::class, 'myCompetitions'])->name('dashboard.competitions');
        Route::get('/cansel/{id}', [CompetitionController::class, 'cansel'])
            ->name('dashboard.competitions.cansel')
            ->middleware(["check.participant.isBan"]);

        Route::get('/ajax', [CompetitionController::class, 'ajaxCompetitions'])->name('dashboard.competitions.ajax');
        Route::prefix('/plays')->group(function () {
            Route::get('/', [CompetitionController::class, 'myPlays'])->name('dashboard.competitions.plays');
            Route::get('/ajax', [CompetitionController::class, 'ajaxMyPlays'])->name('dashboard.competitions.plays.ajax');
        });
        Route::prefix('/followings')->group(function () {
            Route::get('/', [FollowingController::class, 'followingCompetitions'])->name('dashboard.competitions.followings');
            Route::get('/blogs', [FollowingController::class, 'followingBlogs'])->name('dashboard.blogs.followings');
            Route::get('/ajax', [FollowingController::class, 'ajaxFollowingCompetitions'])->name('dashboard.competitions.followings.ajax');
            Route::get('/ajax/blogs', [FollowingController::class, 'ajaxFollowingBlogs'])->name('dashboard.blogs.followings.ajax');
            Route::get('/ajax/posts', [FollowingController::class, 'ajaxSavedPosts'])->name('dashboard.posts.saved.ajax');
        });
        Route::get('/create', [CompetitionController::class, 'createCompetitions'])->name('dashboard.competitions.create');
        Route::get('/create/{type}', [CompetitionController::class, 'createCustomCompetitions'])->name('dashboard.competitions.create.custom');
        Route::get('/ajaxForm', [CompetitionController::class, 'ajaxCompetitionForm'])->name('dashboard.competitions.ajaxForm');
        Route::post('/prepay', [CompetitionController::class, 'prepayCompetition'])->name('dashboard.competitions.prepay');
        Route::post('/store', [CompetitionController::class, 'storeCompetitions'])->name('dashboard.competitions.store');
        Route::post('/announcement', [CompetitionController::class, 'storeAnnouncement'])->name('dashboard.competitions.announcement');
        Route::post('/terms', [CompetitionController::class, 'storeTerms'])->name('dashboard.competitions.terms');
        Route::prefix('AT{id}')->group(function () {
            Route::get('/', [CompetitionController::class, 'editCompetitions'])->name('dashboard.competitions.edit')
                ->setDefaults(['roleLabel'=> 'ویرایش  مسابقه','isMenu'=> false,'isParent'=> false]);

            Route::post('/', [CompetitionController::class, 'actionHandler'])->name('dashboard.competitions.action');
        });
    });

Route::get('/pro', [ProController::class, 'proPlans'])->name('dashboard.pro');


Route::get('/logout', ['as' => 'dashboard.logout', 'uses' => 'App\Http\Controllers\Dashboard\LogoutController@logout']); // Logout From Account
