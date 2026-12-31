<?php

use Bridge\DoorController;
use Bridge\ShopController;
use Illuminate\Support\Facades\Route;

// /extensions/bridge. The shop signs what it asks, so it needs neither a session nor the form token.
Route::post('/shop/{word}', ShopController::class)->withoutMiddleware('web')->where('word', '[a-z]{1,12}');
Route::get('/in', [DoorController::class, 'in'])->middleware('throttle:bridge');
Route::get('/join', [DoorController::class, 'join'])->middleware('throttle:bridge');
// For people who are signed in. They need the session, so they are not part of the API.
Route::middleware(['auth', 'throttle:bridge'])->group(function (): void {
    Route::get('/near', [DoorController::class, 'near']);
    Route::get('/here/{server}', [DoorController::class, 'here'])->whereUuid('server');
    Route::post('/join', [DoorController::class, 'yes']);
    Route::delete('/join', [DoorController::class, 'no']);
    Route::post('/over', [DoorController::class, 'shop']);
});
