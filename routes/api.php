<?php

use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\api\CompetitionController;
use App\Http\Controllers\api\HomeController;
use App\Http\Controllers\api\RegisterController;
use App\Http\Controllers\api\LoginController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
Route::get('/',[HomeController::class,'index']);
Route::prefix('tournaments')->group(function () {
    Route::get('/', [CompetitionController::class, 'index']);
    Route::get('/search', [CompetitionController::class, 'search']);
    Route::get('/{slug}', [CompetitionController::class, 'show']);
    Route::post('/{id}/action', [CompetitionController::class, 'actionHandler']);
});



Route::middleware([
    \App\Http\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    'throttle:api-auth',
])->group(function () {
    Route::post('/register', [RegisterController::class, 'register'])->block();
    Route::post('/register/verify', [RegisterController::class, 'verifyOtp'])->block();
});

// Login
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:api-auth');                 // Login with email/phone + password
Route::post('/logout', [LoginController::class, 'logout'])->middleware('jwt.verify'); // Logout

// Protected routes (auth required)
Route::get('/user', [LoginController::class, 'me'])->middleware('jwt.verify');
// Public API's
Route::any('countries', [App\Http\Controllers\api\CountriesController::class, 'index'])->name('api.countries');
Route::any('provinces', [App\Http\Controllers\api\ProvincesController::class, 'index'])->name('api.provinces');
Route::any('cities', [App\Http\Controllers\api\CitiesController::class, 'index'])->name('api.cities');

Route::prefix('/users')->group(function () {
    Route::get('search', [App\Http\Controllers\api\UsersController::class, 'search'])->name('api.users.search'); // جستجوی کاربران
});


Route::prefix('/games')->group(function(){
    Route::any('/', [ 'as' => 'api.games.index', 'uses' => 'App\Http\Controllers\api\GameController@index']); // دریافت لیست بازی ها
    Route::any('/{game_id}', [ 'as' => 'api.games.show', 'uses' => 'App\Http\Controllers\api\GameController@single']); // دریافت اطلاعات بازی
    Route::any('/{game_id}/categories/', [ 'as' => 'api.games.category', 'uses' => 'App\Http\Controllers\api\GameController@single']); // دریافت اطلاعات بازی
});
Route::middleware('jwt.verify')->group(function (){
Route::prefix('dashboard/settings')->group(function () {
        Route::get('/', [\App\Http\Controllers\api\Dashboard\SettingController::class, 'index']);
//        Route::put('/', [SettingsController::class, 'update']);
    });
Route::prefix('/competitions')->group(function(){
        Route::get('/', [ 'as' => 'api.competitions.index', 'uses' => 'App\Http\Controllers\api\Dashboard\CompetitionController@index']); // دریافت لیست مسابقات
        Route::get('/{slug}', [ 'as' => 'api.competitions.show', 'uses' => 'App\Http\Controllers\api\Dashboard\CompetitionController@show']); // دریافت اطلاعات مسابقه

    });
Route::post('/blog/{slug}/comments', ['as' => 'api.blog.comments.new', 'uses' => 'App\Http\Controllers\api\BlogController@newComment']); // Post New Comment
Route::any('/blog/{slug}/report', [App\Http\Controllers\api\BlogController::class, 'reportComment'])->name('api.report.comment'); // لایک
Route::delete('blog/delete/{commentId}', [BlogController::class, 'deleteComment'])->name('api.blog.comment.delete');


});
Route::prefix('/blog')->group(function () {
    Route::get('/', ['as' => 'api.blog', 'uses' => 'App\Http\Controllers\api\BlogController@index']); // Blog Page
    Route::get('/{slug}/comments', ['as' => 'api.blog.comments', 'uses' => 'App\Http\Controllers\api\BlogController@comments']); // Post Get Comments
//
    Route::get('/{slug}', [BlogController::class, 'single'])->name('api.blog.single');
//    Route::get('/category/{slug}', [BlogController::class, 'category'])->name('blog.category');

});
Route::get('/{slug}', ['as' => 'api.pages', 'uses' => 'App\Http\Controllers\api\PageController@index']); // مشاهده برگه

