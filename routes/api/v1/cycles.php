<?php

use App\Http\Controllers\Api\V1\CycleController;
use Illuminate\Support\Facades\Route;

Route::post('groups/{group}/cycles/start', [CycleController::class, 'start'])->name('cycles.start');

Route::prefix('cycles')->name('cycles.')->group(function (): void {
    Route::post('{cycle}/winner/lottery', [CycleController::class, 'lottery'])->name('winner.lottery');
    Route::post('{cycle}/winner/manual', [CycleController::class, 'manualWinner'])->name('winner.manual');
    Route::get('{cycle}/eligible-winners', [CycleController::class, 'eligibleWinners'])->name('eligible');
});
