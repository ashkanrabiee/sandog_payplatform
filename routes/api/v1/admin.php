<?php

use App\Http\Controllers\Api\V1\AdminController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('users', [AdminController::class, 'users'])->name('users');
    Route::get('groups', [AdminController::class, 'groups'])->name('groups');
    Route::get('audit-logs', [AdminController::class, 'auditLogs'])->name('audit-logs');
    Route::get('analytics/overview', [AdminController::class, 'analyticsOverview'])->name('analytics.overview');
});
