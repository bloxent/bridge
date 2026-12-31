<?php

use Bridge\AdminController;
use Illuminate\Support\Facades\Route;

// /api/admin/extensions/bridge. The panel lets only root administrators in.
Route::get('/', [AdminController::class, 'show']);
Route::get('/code', [AdminController::class, 'code']);
Route::post('/code', [AdminController::class, 'renew']);
Route::delete('/code', [AdminController::class, 'drop']);
Route::post('/test', [AdminController::class, 'test']);
