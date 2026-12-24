<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\Core\Controllers\MenuItemController;

// Routes de gestion de l'entité MenuItem (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/Core')->group(function () {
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

        Route::prefix('data')->group(function () {
            Route::post('menuItems/import', [MenuItemController::class, 'import'])
                ->name('menuItems.import');
            Route::get('menuItems/export/{format}', [MenuItemController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('menuItems.export');
        });
    });
});
