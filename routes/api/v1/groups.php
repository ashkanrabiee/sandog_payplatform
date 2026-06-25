<?php

use App\Http\Controllers\Api\V1\GroupController;
use Illuminate\Support\Facades\Route;

Route::prefix('groups')->name('groups.')->group(function (): void {
    Route::get('/', [GroupController::class, 'index'])->name('index');
    Route::post('/', [GroupController::class, 'store'])->name('store');
    Route::get('{group}', [GroupController::class, 'show'])->name('show');
    Route::put('{group}', [GroupController::class, 'update'])->name('update');
    Route::post('{group}/members', [GroupController::class, 'joinRequest'])->name('members.join');
    Route::put('{group}/members/{user}', [GroupController::class, 'decideMember'])->name('members.decide');
    Route::get('{group}/cycles', [GroupController::class, 'cycles'])->name('cycles');
});
