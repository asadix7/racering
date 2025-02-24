<?php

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
// Test =>>>> TODO: Remove this route
Route::post('upload', [\App\Http\Controllers\TestAPI::class, 'upload'])->name('api.upload');

// Public API's
Route::any('countries', [App\Http\Controllers\api\CountriesController::class, 'index'])->name('api.countries');
Route::any('provinces', [App\Http\Controllers\api\ProvincesController::class, 'index'])->name('api.provinces');
Route::any('cities', [App\Http\Controllers\api\CitiesController::class, 'index'])->name('api.cities');

Route::prefix('/users')->group(function () {
    Route::get('search', [App\Http\Controllers\api\UsersController::class, 'search'])->name('api.users.search'); // جستجوی کاربران
});

/*
Route::prefix('/games')->group(function(){
    Route::any('/', [ 'as' => 'api.games.all', 'uses' => 'App\Http\Controllers\api\GameController@index']); // دریافت لیست بازی ها
    Route::any('/{game_id}', [ 'as' => 'api.games.single', 'uses' => 'App\Http\Controllers\api\GameController@single']); // دریافت اطلاعات بازی
});

Route::prefix('/competitions')->group(function(){
    Route::any('/', [ 'as' => 'api.competitions.all', 'uses' => 'App\Http\Controllers\api\CompetitionController@index']); // دریافت لیست مسابقات
    Route::any('/{competition_id}', [ 'as' => 'api.competitions.single', 'uses' => 'App\Http\Controllers\api\CompetitionController@single']); // دریافت اطلاعات مسابقه
});
*/
