<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Auth routes (Phase 2)
    require __DIR__.'/api/v1/auth.php';

    // Protected routes
    Route::middleware('auth:sanctum')->group(function (): void {
        // Groups (Phase 6)
        require __DIR__.'/api/v1/groups.php';

        // Cycles (Phase 6)
        require __DIR__.'/api/v1/cycles.php';

        // Payments (Phase 6)
        require __DIR__.'/api/v1/payments.php';

        // Wallet (Phase 6)
        require __DIR__.'/api/v1/wallet.php';

        // Admin (Phase 6)
        require __DIR__.'/api/v1/admin.php';
    });
});
