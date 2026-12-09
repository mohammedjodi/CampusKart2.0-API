<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\StateController;
use App\Http\Controllers\Api\UniversityController;
use App\Http\Controllers\Api\ProfileController;


Route::get('/user', function (Request $request) {
    // $session-cookie = $request->cookie('campuskart-session');
    // $xsrfToken = $request->cookie('XSRF-TOKEN');

    $user = $request->user()->load('university:id,name');
    if ($user->avatar) {
        $user->avatar = Storage::disk('public')->url(
            ltrim($user->avatar, '/')
        );
    }

    $user->makeHidden('university_id');

    return $user;

})->middleware('auth:sanctum');


// User Lookups 
Route::group(['prefix' => 'lookups' ] , function(){

    Route::get('/states', [StateController::class, 'index']);
    Route::get('/states/{state_id}/universities', [StateController::class, 'universities']);
});
