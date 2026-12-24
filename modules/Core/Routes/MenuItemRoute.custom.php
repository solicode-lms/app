<?php

use Illuminate\Support\Facades\Route;
use Modules\Core\Controllers\MenuItemController;

Route::middleware('auth')->group(function () {
    Route::prefix('/admin/Core')->group(function () {
        Route::post('menuItems/sync-from-code', [MenuItemController::class, 'syncFromCode'])
            ->name('menuItems.syncFromCode');
        Route::post('menuItems/generate-for-role', [MenuItemController::class, 'generateForRole'])
            ->name('menuItems.generateForRole');
        Route::post('menuItems/reset-for-role', [MenuItemController::class, 'resetForRole'])
            ->name('menuItems.resetForRole');
        Route::post('menuItems/reorder', [MenuItemController::class, 'reorder'])
            ->name('menuItems.reorder');
    });
});
