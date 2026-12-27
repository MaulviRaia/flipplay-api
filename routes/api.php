<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Autentikasi JWT
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::get('/media', [MediaController::class, 'index']);
Route::get('/media/{media}', [MediaController::class, 'show']);

// Middleware dan proteksi route
Route::middleware('auth:api')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::get('/users/{user}/collection', [UserController::class, 'collection']);
    Route::post('/users/{user}/collection', [UserController::class, 'addToCollection']);
    Route::delete('/users/{user}/collection/{media}', [UserController::class, 'removeFromCollection']);
});

// Creator Studio: seluruh CRUD dilindungi autentikasi dan role creator.
Route::prefix('creator/studio')
    ->middleware(['auth:api', 'role:creator'])
    ->name('creator.studio.')
    ->group(function () {
        Route::apiResource('media', MediaController::class)->parameters([
            'media' => 'media',
        ]);
    });
