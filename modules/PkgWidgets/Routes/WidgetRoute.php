<?php
// Gapp v3

use Illuminate\Support\Facades\Route;
use Modules\PkgWidgets\Controllers\WidgetController;

Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgWidgets')->group(function () {
        Route::get('widgets/{id}/field/{field}/meta', [WidgetController::class, 'fieldMeta'])
            ->name('widgets.field.meta');
        Route::patch('widgets/{id}/inline', [WidgetController::class, 'patchInline'])
            ->name('widgets.patchInline');

        Route::get('widgets/getData', [WidgetController::class, 'getData'])
            ->name('widgets.getData');
        Route::post('widgets/sync-from-code', [WidgetController::class, 'syncFromCode'])
            ->name('widgets.syncFromCode');
        Route::post('widgets/bulk-delete', [WidgetController::class, 'bulkDelete'])
            ->name('widgets.bulkDelete');
        Route::post('widgets/bulk-update', [WidgetController::class, 'bulkUpdate'])
            ->name('widgets.bulkUpdate');
        Route::post('widgets/data-calcul', [WidgetController::class, 'dataCalcul'])
            ->name('widgets.dataCalcul');
        Route::post('widgets/update-attributes', [WidgetController::class, 'updateAttributes'])
            ->name('widgets.updateAttributes');

        Route::prefix('data')->group(function () {
            Route::post('widgets/import', [WidgetController::class, 'import'])
                ->name('widgets.import');
            Route::get('widgets/export/{format}', [WidgetController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('widgets.export');
        });

        Route::resource('widgets', WidgetController::class)
            ->parameters(['widgets' => 'widget']);
    });
});
