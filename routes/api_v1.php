<?php

use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\ManageEventController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\TokenController;
use Illuminate\Support\Facades\Route;

Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');

Route::post('/auth/tokens', [TokenController::class, 'store'])
    ->middleware('throttle:login')
    ->name('auth.tokens.store');

Route::delete('/auth/tokens/current', [TokenController::class, 'destroy'])
    ->middleware('auth:sanctum')
    ->name('auth.tokens.destroy');

Route::middleware(['auth:sanctum', 'abilities:events:write'])->group(function () {
    Route::post('/events', [ManageEventController::class, 'store'])->name('events.store');
    Route::patch('/events/{event}', [ManageEventController::class, 'update'])->name('events.update');
    Route::post('/events/{event}/publish', [ManageEventController::class, 'publish'])->name('events.publish');
});

Route::middleware(['auth:sanctum', 'abilities:events:write'])->group(function () {
    Route::post('/events', [ManageEventController::class, 'store'])->name('events.store');
    Route::patch('/events/{event}', [ManageEventController::class, 'update'])->name('events.update');
    Route::post('/events/{event}/publish', [ManageEventController::class, 'publish'])->name('events.publish');
});

Route::post('/orders', [OrderController::class, 'store'])
    ->middleware('auth:sanctum') // il faut être connecté (sinon 401)
    ->name('orders.store');
