<?php

use App\Http\Controllers\Api\V1\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('cycles/{cycle}/payments', [PaymentController::class, 'index'])->name('payments.index');

Route::prefix('payments')->name('payments.')->group(function (): void {
    Route::post('{payment}/pay', [PaymentController::class, 'pay'])->name('pay');
    Route::post('{payment}/confirm', [PaymentController::class, 'confirm'])->name('confirm');
});
