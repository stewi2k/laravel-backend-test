<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::apiResource('users', UserController::class);

    Route::get('/search/name', [SearchController::class, 'searchByName']);
    Route::get('/search/nim', [SearchController::class, 'searchByNim']);
    Route::get('/search/ymd', [SearchController::class, 'searchByYmd']);
});