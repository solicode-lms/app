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

        Route::get('menuItems/{id}/field/{field}/meta', [MenuItemController::class, 'fieldMeta'])
            ->name('menuItems.field.meta');
        Route::patch('menuItems/{id}/inline', [MenuItemController::class, 'patchInline'])
            ->name('menuItems.patchInline');
        Route::get('menuItems/getData', [MenuItemController::class, 'getData'])
            ->name('menuItems.getData');
        Route::post('menuItems/bulk-delete', [MenuItemController::class, 'bulkDelete'])
            ->name('menuItems.bulkDelete');
        Route::post('menuItems/bulk-update', [MenuItemController::class, 'bulkUpdate'])
            ->name('menuItems.bulkUpdate');
        Route::post('menuItems/data-calcul', [MenuItemController::class, 'dataCalcul'])
            ->name('menuItems.dataCalcul');
        Route::post('menuItems/update-attributes', [MenuItemController::class, 'updateAttributes'])
            ->name('menuItems.updateAttributes');

        Route::resource('menuItems', MenuItemController::class)
            ->parameters(['menuItems' => 'menuItem']);
    });
});
