<?php

use App\Http\Controllers\Api\V1\WalletController;
use Illuminate\Support\Facades\Route;

Route::prefix('wallet')->name('wallet.')->group(function (): void {
    Route::get('balance', [WalletController::class, 'balance'])->name('balance');
    Route::get('ledger', [WalletController::class, 'ledger'])->name('ledger');
});
