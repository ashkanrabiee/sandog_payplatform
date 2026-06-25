<?php

use Illuminate\Support\Facades\Route;

// Phase 6 — routes registered here are auth-protected via the parent middleware group
Route::get('wallet/balance', fn () => null)->name('wallet.balance');
Route::get('wallet/ledger', fn () => null)->name('wallet.ledger');
