<?php

use App\Http\Controllers\Admin\ACL\RoleController;
use App\Http\Controllers\Admin\BadWordsController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\CheckoutController;
use App\Http\Controllers\Admin\CommentController;
use App\Http\Controllers\Admin\CompetitionController;
use App\Http\Controllers\Admin\DiscountController;
use App\Http\Controllers\Admin\FAQController;
use App\Http\Controllers\Admin\FinancialController;
use App\Http\Controllers\Admin\GameController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\IdentifyController;
use App\Http\Controllers\Admin\IncomeController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\RuleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ThemeOptions;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserReportController;
use App\Http\Controllers\Admin\VisitController;
use App\Http\Controllers\Frontend\TagController;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Route;


Route::get('/', function () { return Redirect::route('admin.home');});

Route::post('/optimize', ['as' => 'admin.optimize', 'uses' => 'App\Http\Controllers\Admin\OptimizeController@index']); // API بهینه سازی (حذف کش)
Route::post('/icons', ['as' => 'admin.icons', 'uses' => 'App\Http\Controllers\Admin\IconController@index']); // API دریافت لیست آیکن ها
Route::prefix('/visits')->group(function () {
    Route::get('/', [VisitController::class, 'index'])->name('admin.visits.all');
});



Route::get('/home', [HomeController::class, 'index'])
    ->name('admin.home')
    ->setDefaults(['roleLabel'=> ' صفحه داشبورد ادمین','isMenu'=> true,'isParent'=> true]);

Route::get('/financial', [FinancialController::class, 'index'])
    ->name('admin.financial.all')
    ->setDefaults(['roleLabel'=> 'لیست امور مالی','isMenu'=> true,'isParent'=> true]);

Route::get('/frozenAssets', [FinancialController::class, 'frozenAssets'])
    ->name('admin.frozenAssets.all')
    ->setDefaults(['roleLabel'=> 'لیست بلوکه شده ها','isMenu'=> true,'isParent'=> true]);

Route::get('/wallTransactions', [FinancialController::class, 'wallTransactions'])
    ->name('admin.wallTransactions.all')
    ->setDefaults(['roleLabel'=> 'لیست گزارش کیف پول','isMenu'=> true,'isParent'=> true]);


Route::get('/income', [IncomeController::class, 'index'])
    ->name('admin.income.all')
    ->setDefaults(['roleLabel'=> 'درآمد سایت','isMenu'=> true,'isParent'=> true]);


Route::prefix('/badwords')->group(function () {
    Route::get('/', [BadWordsController::class, 'index'])
            ->name('admin.badwords.all')
           ->setDefaults(['roleLabel'=> 'لیست  سانسورها','isMenu'=> true,'isParent'=> true]);

    Route::post('/', [BadWordsController::class, 'store'])
        ->name('admin.badwords.store')
        ->setDefaults(['roleLabel'=> 'ثبت  سانسور','isMenu'=> true,'isParent'=> false]);

    Route::post('/destroy/{badWord}', [BadWordsController::class, 'destroy'])
        ->name('admin.badwords.destroy')
        ->setDefaults(['roleLabel'=> 'حذف  سانسور','isMenu'=> true,'isParent'=> false]);
});
Route::prefix('/checkouts')->group(function () {
    Route::get('/', [CheckoutController::class, 'index'])
        ->name('admin.withdraw.all')
        ->setDefaults(['roleLabel'=> 'لیست تسویه ها','isMenu'=> true,'isParent'=> true]);

    Route::post('/action', [CheckoutController::class, 'action'])->name('admin.withdraw.action')
        ->setDefaults(['roleLabel'=> 'تغییر وضعیت درخواست تسویه','isMenu'=> false,'isParent'=> false]);

});
Route::prefix('/notifications')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])
        ->name('admin.notifications.all')
        ->setDefaults(['roleLabel'=> 'لیست اعلانات','isMenu'=> true,'isParent'=> true]);
    Route::post('/add', [NotificationController::class, 'sendAnnouncement'])->name('admin.notifications.sendAnnouncement')
        ->setDefaults(['roleLabel'=> 'ثبت  اعلان','isMenu'=> true,'isParent'=> false]);
    Route::get('/read-all', [NotificationController::class, 'readAll'])->name('admin.notifications.read.all')
        ->setDefaults(['roleLabel'=> ' تغییر همه اعلان به وضعیت خوانده شده','isMenu'=> false,'isParent'=> false]);

    Route::get('/add', [NotificationController::class, 'create'])->name('admin.notification.add');
    Route::post('/read', [NotificationController::class, 'read'])->name('admin.notifications.read');

});
Route::prefix('/identify')->group(function () {
    Route::get('/', [IdentifyController::class, 'index'])->name('admin.identify.all')
        ->setDefaults(['roleLabel'=> 'لیست احراز هویت ها','isMenu'=> true,'isParent'=> true]);
});
Route::prefix('comments')->group(function () {
    Route::get('/', [CommentController::class, 'index'])->name('admin.comments')
        ->setDefaults(['roleLabel'=> 'لیست نظرات','isMenu'=> false,'isParent'=> true]);

    Route::post('/action', [CommentController::class, 'action'])->name('admin.comments.action')
        ->setDefaults(['roleLabel'=> 'تغییر وضعیت  نظرات ','isMenu'=> false,'isParent'=> false]);

    Route::get('/reports', [CommentController::class, 'reports'])->name('admin.comments.reports')
        ->setDefaults(['roleLabel'=> 'لیست گزارش خطا','isMenu'=> true,'isParent'=> true]);
});
Route::prefix('/plans')->group(callback: function () {

    Route::get('/', [PlanController::class, 'index'])->name('admin.plans.all')
        ->setDefaults(['roleLabel'=> 'لیست تعرفه ها','isMenu'=> true,'isParent'=> true]);

    Route::post('/store', [PlanController::class, 'store'])->name('admin.plans.store')
             ->setDefaults(['roleLabel'=> 'ثبت تعرفه ','isMenu'=> false,'isParent'=> true]);
    Route::delete('/destroy/{id}', [PlanController::class, 'destroy'])->name('admin.plans.destroy')
        ->setDefaults(['roleLabel'=> 'حذف تعرفه ','isMenu'=> false,'isParent'=> false]);
    Route::get('/edit/{plan}', [PlanController::class, 'edit'])->name('admin.plans.edit')
        ->setDefaults(['roleLabel'=> 'ویرایش تعرفه ','isMenu'=> false,'isParent'=> false]);


    Route::patch('/update/{plan}', [PlanController::class, 'update'])->name('admin.plans.update');

});
Route::prefix('/discount')->group(function () {

    Route::get('/', [DiscountController::class, 'index'])->name('admin.discount.all')
         ->setDefaults(['roleLabel'=> 'لیست کدتخفیف ها','isMenu'=> true,'isParent'=> true]);
    Route::post('/store', [DiscountController::class, 'store'])->name('admin.discount.store')
         ->setDefaults(['roleLabel'=> 'ثبت کدتخفیف ها','isMenu'=> false,'isParent'=> false]);
    Route::delete('/destroy/{id}', [DiscountController::class, 'destroy'])->name('admin.discount.destroy')
         ->setDefaults(['roleLabel'=> 'حذف کدتخفیف ها','isMenu'=> false,'isParent'=> false]);
    Route::get('/edit/{plan}', [DiscountController::class, 'edit'])->name('admin.discount.edit')
         ->setDefaults(['roleLabel'=> 'ویرایش کدتخفیف ها','isMenu'=> false,'isParent'=> false]);

    Route::patch('/update/{plan}', [DiscountController::class, 'update'])->name('admin.discount.update');
});
Route::prefix('/users')->group(function () {
    Route::get('/', [UserController::class, 'index'])->name('admin.users.all')
        ->setDefaults(['roleLabel'=> ' لیست کاربران','isMenu'=> true,'isParent'=> true]);

    Route::post('/{id}/delete', [UserController::class, 'destroy'])->name('admin.users.delete')
        ->setDefaults(['roleLabel'=> ' حذف کاربران','isMenu'=> false,'isParent'=> false]);

    Route::get('/{id}/edit', [UserController::class, 'edit'])->name('admin.users.edit')
            ->setDefaults(['roleLabel'=> ' ویرایش کاربران','isMenu'=> false,'isParent'=> false]);

    Route::post('/add', [UserController::class, 'create'])->name('admin.users.create')
            ->setDefaults(['roleLabel'=> ' افزودن کاربر جدید','isMenu'=> true,'isParent'=> false]);

    Route::post('/{id}/edit', [UserController::class, 'update'])->name('admin.users.update');

});
Route::prefix('/games')->group(function () {
    Route::post('/add', [GameController::class, 'store'])->name('admin.games.store');
    Route::post('/{id}/edit', [GameController::class, 'update'])->name('admin.games.update');


    Route::get('/', [GameController::class, 'index'])->name('admin.games.all')
        ->setDefaults(['roleLabel'=> ' لیست بازی ها','isMenu'=> true,'isParent'=> true]);
    Route::get('/add', [GameController::class, 'add'])->name('admin.games.add')
        ->setDefaults(['roleLabel'=> 'افزودن بازی جدید','isMenu'=> true,'isParent'=> true]);
    Route::get('/{id}/edit', [GameController::class, 'edit'])->name('admin.games.edit')
        ->setDefaults(['roleLabel'=> 'ویرایش بازی ','isMenu'=> false,'isParent'=> false]);
    Route::get('/categories', [GameController::class, 'categories'])->name('admin.games.categories')
        ->setDefaults(['roleLabel'=> 'لیست  دسته بندی بازی ها ','isMenu'=> true,'isParent'=> false]);
    Route::post('/categories', [GameController::class, 'manageCategories'])->name('admin.games.categories.update')
        ->setDefaults(['roleLabel'=> 'مدیریت  دسته بندی بازی','isMenu'=> false,'isParent'=> false]);
    Route::get('/consoles', [GameController::class, 'consoles'])->name('admin.games.consoles')
        ->setDefaults(['roleLabel'=> 'لیست  کنسول ها ','isMenu'=> true,'isParent'=> false]);
    Route::post('/consoles', [GameController::class, 'manageConsoles'])->name('admin.games.consoles.update')
        ->setDefaults(['roleLabel'=> 'مدیریت  کنسول ها ','isMenu'=> false,'isParent'=> false]);
});
Route::prefix('/blog')->group(function () {
    Route::post('/add', [BlogController::class, 'store'])->name('admin.blog.post.store');
    Route::post('/post/{id}/edit', [BlogController::class, 'update'])->name('admin.blog.post.update');


    Route::get('/', [BlogController::class, 'index'])->name('admin.blog.posts')
        ->setDefaults(['roleLabel'=> 'لیست  پست ها ','isMenu'=> true,'isParent'=> true]);
    Route::get('/add', [BlogController::class, 'add'])->name('admin.blog.post.add')
        ->setDefaults(['roleLabel'=> 'ثبت   پست جدید ','isMenu'=> true,'isParent'=> false]);
    Route::get('/post/{id}/edit', [BlogController::class, 'edit'])->name('admin.blog.post.edit')
        ->setDefaults(['roleLabel'=> 'ویرایش  پست','isMenu'=> false,'isParent'=> false]);

    Route::get('/categories', [BlogController::class,'categories'])->name('admin.blog.categories')
        ->setDefaults(['roleLabel'=> 'لیست دسته بندی پست ها','isMenu'=> true,'isParent'=> false]);

    Route::post('/categories', [BlogController::class,'manageCategories'])->name('admin.blog.categories.update')
        ->setDefaults(['roleLabel'=> 'مدیریت دسته پست ها','isMenu'=> false,'isParent'=> false]);
});
Route::prefix('/tags')->group(function () {
    Route::get('/load', [TagController::class, 'load'])->name('admin.tags.load'); // واکشی تگ‌ها
    Route::post('/tags', [TagController::class, 'store'])->name('admin.tags.add'); // ایجاد تگ جدید
    Route::get('/', [TagController::class, 'loadByIds'])->name('admin.tags.loadByIds'); // ایجاد تگ جدید
});
Route::prefix('/reports')->group(function () {
    Route::get('/', [UserReportController::class, 'index'])->name('admin.reports')
         ->setDefaults(['roleLabel'=> 'لیست ریپورت ها','isMenu'=> true,'isParent'=> false]);
    Route::get('/{id}', [UserReportController::class, 'visit'])->name('admin.reports.visit')
        ->setDefaults(['roleLabel'=> 'مشاهده ریپورت ','isMenu'=> false,'isParent'=> false]);
    Route::patch('/{id}', [UserReportController::class, 'updateStatus'])->name('admin.reports.update')
        ->setDefaults(['roleLabel'=> 'تغییر وضعیت  ریپورت ','isMenu'=> false,'isParent'=> false]);
});
Route::prefix('/pages')->group(function () {

    Route::post('/add', [PageController::class, 'store'])->name('admin.pages.store');
    Route::post('/{id}/edit', [PageController::class, 'update'])->name('admin.pages.update');


    Route::get('/', [PageController::class, 'index'])->name('admin.pages.all')
        ->setDefaults(['roleLabel'=> 'لیست برگه ها','isMenu'=> true,'isParent'=> true]);
    Route::get('/add', [PageController::class, 'add'])->name('admin.pages.add')
        ->setDefaults(['roleLabel'=> 'افزودن  برگه جدید','isMenu'=> true,'isParent'=> false]);
    Route::get('/{id}/edit', [PageController::class, 'edit'])->name('admin.pages.edit')
        ->setDefaults(['roleLabel'=> 'ویرایش  برگه ','isMenu'=> false,'isParent'=> false]);
});
Route::prefix('/tournaments')->group(function () {

    Route::get('/', [CompetitionController::class, 'index'])->name('admin.competitions.all')
        ->setDefaults(['roleLabel'=> 'لیست مسابقات ','isMenu'=> true,'isParent'=> true]);

    Route::post('/{id}/slider', [CompetitionController::class, 'slider'])->name('admin.competitions.slider')
        ->setDefaults(['roleLabel'=> 'نمایش مسابقه در اسلایدر صفحه اصلی ','isMenu'=> false,'isParent'=> false]);

    Route::get('/{id}/review', [CompetitionController::class, 'review'])->name('admin.competitions.review')
        ->setDefaults(['roleLabel'=> 'بررسی مسابقه ','isMenu'=> false,'isParent'=> false]);

    Route::post('/{id}/approval', [CompetitionController::class, 'approval'])->name('admin.competitions.approval')
        ->setDefaults(['roleLabel'=> 'تایید یا رد مسابقه ','isMenu'=> false,'isParent'=> false]);

    Route::get('/{id}', [CompetitionController::class, 'delete'])->name('admin.competitions.delete')
        ->setDefaults(['roleLabel'=> 'حذف مسابقات ','isMenu'=> false,'isParent'=> false]);

});
Route::prefix('/nav-menus')->group(function () {
    Route::get('/', [MenuController::class, 'index'])->name('admin.menus.all')
        ->setDefaults(['roleLabel'=> 'لیست فهرست ها ','isMenu'=> true,'isParent'=> true]);
    Route::post('/', [MenuController::class, 'update'])->name('admin.menus.update')
        ->setDefaults(['roleLabel'=> 'ویرایش فهرست ها ','isMenu'=> false,'isParent'=> false]);
});
Route::prefix('/tickets')->group(function () {


    Route::get('/', [TicketController::class,'index'])->name('admin.tickets')
        ->setDefaults(['roleLabel'=> 'لیست   تیکت ها ','isMenu'=> false,'isParent'=> false]);


    Route::post('/', ['as' => 'admin.tickets.list', 'uses' => 'App\Http\Controllers\Admin\TicketController@tickets']); // دریافت لیست تیکت ها
    Route::post('/messages', ['as' => 'admin.tickets.messages', 'uses' => 'App\Http\Controllers\Admin\TicketController@messages']); // دریافت پیام ها
    Route::post('/sendMessage', [TicketController::class,'sendMessage'])->name('admin.tickets.sendMessage')
        ->setDefaults(['roleLabel'=> 'ارسال پیام برای تیکت','isMenu'=> false,'isParent'=> false]);

    Route::post('/deleteMessage', ['as' => 'admin.tickets.deleteMessage', 'uses' => 'App\Http\Controllers\Admin\TicketController@deleteMessage']); // ارسال پیام
    Route::post('/editMessage', ['as' => 'admin.tickets.editMessage', 'uses' => 'App\Http\Controllers\Admin\TicketController@editMessage']); // ارسال پیام
    Route::post('/createTicket', ['as' => 'admin.tickets.create', 'uses' => 'App\Http\Controllers\Admin\TicketController@createTicket']); // ایجاد تیکت جدید



    Route::post('/setStatus', [TicketController::class,'setStatus'])->name('admin.tickets.setStatus')
        ->setDefaults(['roleLabel'=> 'تغییر وضعیت تیکت','isMenu'=> false,'isParent'=> false]);

    Route::get('/categories', [TicketController::class,'categories'])->name('admin.tickets.categories')
        ->setDefaults(['roleLabel'=> 'لیست دسته بندی تیکت ها','isMenu'=> true,'isParent'=> false]);

    Route::post('/categories', [TicketController::class,'manageCategories'])->name('admin.tickets.categories.update')
        ->setDefaults(['roleLabel'=> 'تغییرات دسته تیکت ها','isMenu'=> false,'isParent'=> false]);

    Route::get('/{id}', [TicketController::class,'visit'])->name('admin.tickets.visit')
        ->setDefaults(['roleLabel'=> 'مشاهده  تیکت ','isMenu'=> false,'isParent'=> false]);


});
Route::prefix('/faq')->group(function () {
    Route::get('/questions', [FAQController::class, 'index'])->name('admin.faq.questions')
        ->setDefaults(['roleLabel'=> 'لیست FAQ','isMenu'=> true,'isParent'=> true]);

    Route::post('/questions', [FAQController::class, 'updateFAQ'])->name('admin.faq.update')
        ->setDefaults(['roleLabel'=> 'ویرایش FAQ','isMenu'=> false,'isParent'=> false]);

    Route::get('/categories', [FAQController::class, 'categories'])->name('admin.faq.categories')
        ->setDefaults(['roleLabel'=> 'لیست دسته بندی  FAQ','isMenu'=> true,'isParent'=> false]);

    Route::post('/categories', [FAQController::class, 'manageCategories'])->name('admin.faq.categories.update')
        ->setDefaults(['roleLabel'=> 'تغییرات دسته FAQ','isMenu'=> false,'isParent'=> false]);


});


Route::prefix('/groups')->group(function () {
    Route::get('/', [RoleController::class, 'index'])->name('admin.groups.list')
        ->setDefaults(['roleLabel'=> 'لیست گروه  های ادمین','isMenu'=> true,'isParent'=> false]);
    Route::post('/categories', [RoleController::class, 'manageCategories'])->name('admin.groups.categories.update')
        ->setDefaults(['roleLabel'=> 'مدیریت  گروه   های ادمین','isMenu'=> false,'isParent'=> false]);

    Route::get('/permissions/{roleId}', [RoleController::class, 'permissions'])->name('admin.groups.permissions')
        ->setDefaults(['roleLabel'=> 'اختصاص دسترسی به  گروه  های ادمین','isMenu'=> true,'isParent'=> false]);

    Route::get('/adduser/{roleId}', [RoleController::class, 'adduser'])->name('admin.groups.adduser')
        ->setDefaults(
            ['roleLabel'=> 'اختصاص کاربر به  گروه  های ادمین',
                'isMenu'=> true,
                'isParent'=> false]);


    Route::post('/syncPermissionsToRole', [RoleController::class, 'syncPermissionsToRole'])
        ->name('admin.groups.permissions.store');


    Route::post('/syncUserToRole', [RoleController::class, 'syncUserToRole'])
        ->name('admin.groups.adduser.store');



});


Route::prefix('/rules')->group(function () {
    Route::get('/', [RuleController::class, 'index'])->name('admin.rules')
        ->setDefaults(['roleLabel'=> 'لیست قوانین','isMenu'=> true,'isParent'=> true]);

    Route::post('/', [RuleController::class, 'updateRules'])->name('admin.rules.update')
        ->setDefaults(['roleLabel'=> 'تغییرات قوانین','isMenu'=> false,'isParent'=> false]);
});
Route::prefix('/locations')->group(function () {

    Route::get('/', [LocationController::class, 'index'])->name('admin.locations.all')
        ->setDefaults(['roleLabel'=> 'لیست لوکیشن ها','isMenu'=> true,'isParent'=> true]);

    Route::post('/', [LocationController::class, 'manageLocations'])->name('admin.locations.update')
        ->setDefaults(['roleLabel'=> 'تغییرات لوکیشن ','isMenu'=> false,'isParent'=> false]);
});
Route::prefix('/settings')->group(function () {

    Route::get('/', [SettingController::class, 'index'])->name('admin.settings.all')
        ->setDefaults(['roleLabel'=> 'لیست تنظیمات سایت ','isMenu'=> true,'isParent'=> true]);

    Route::post('/', [SettingController::class, 'update'])->name('admin.settings.update')
        ->setDefaults(['roleLabel'=> 'تغییرات تنظیمات سایت ','isMenu'=> false,'isParent'=> false]);

});
Route::prefix('/theme-options')->group(function () {

    Route::get('/', [ThemeOptions::class, 'index'])->name('admin.settings.theme.all')
        ->setDefaults(['roleLabel'=> 'لیست تنظیمات قالب ','isMenu'=> true,'isParent'=> true]);

    Route::post('/', [ThemeOptions::class, 'update'])->name('admin.settings.theme.update')
        ->setDefaults(['roleLabel'=> 'تغییرات تنظیمات قالب ','isMenu'=> false,'isParent'=> false]);

});
//Media Section
Route::prefix('/media')->group(function () {
    Route::post('/uploadImages', ['as' => 'api.upload.images', 'uses' => 'App\Http\Controllers\Admin\MediaController@uploadImages']); // آپلود تصاویر ادمین
});

// Team administration: the existing admin group plus TeamPolicy's super-admin gate.
Route::get('/teams', [\App\Http\Controllers\Admin\TeamController::class, 'index'])->name('admin.teams.index');
Route::get('/teams/settings', [\App\Http\Controllers\Admin\TeamController::class, 'settings'])->name('admin.teams.settings');
Route::post('/teams/settings', [\App\Http\Controllers\Admin\TeamController::class, 'saveSettings'])->name('admin.teams.settings.save');
Route::get('/teams/finance', [\App\Http\Controllers\Admin\TeamFinanceController::class, 'index'])->name('admin.teams.finance');
Route::post('/teams/finance/withdrawals/{requestId}', [\App\Http\Controllers\Admin\TeamFinanceController::class, 'resolve'])->whereNumber('requestId')->middleware('throttle:30,1')->name('admin.teams.finance.resolve');
Route::get('/teams/competitions', [\App\Http\Controllers\Admin\TeamCompetitionFinanceController::class, 'index'])->name('admin.teams.competitions');
Route::get('/teams/competitions/{competitionId}', [\App\Http\Controllers\Admin\TeamCompetitionFinanceController::class, 'show'])->whereNumber('competitionId')->name('admin.teams.competitions.show');
Route::post('/teams/competitions/{competitionId}/settle', [\App\Http\Controllers\Admin\TeamCompetitionFinanceController::class, 'settle'])->whereNumber('competitionId')->middleware('throttle:30,1')->name('admin.teams.competitions.settle');
Route::get('/teams/{publicId}', [\App\Http\Controllers\Admin\TeamController::class, 'show'])->name('admin.teams.show');
Route::post('/teams/{publicId}/lifecycle', [\App\Http\Controllers\Admin\TeamController::class, 'lifecycle'])->name('admin.teams.lifecycle');

// Read-only design-system preview; controller enforces super-admin access.
Route::get('/ui-kit', \App\Http\Controllers\Admin\UiKitController::class)->name('admin.ui-kit');
