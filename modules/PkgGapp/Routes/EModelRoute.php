<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\EModelController;

// Routes de gestion de l'entité EModel (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('eModels/{id}/field/{field}/meta', [EModelController::class, 'fieldMeta'])
            ->name('eModels.field.meta');
        Route::patch('eModels/{id}/inline', [EModelController::class, 'patchInline'])
            ->name('eModels.patchInline');

        Route::get('eModels/getData', [EModelController::class, 'getData'])
            ->name('eModels.getData');

        Route::post('eModels/bulk-delete', [EModelController::class, 'bulkDelete'])
            ->name('eModels.bulkDelete');
        Route::post('eModels/bulk-update', [EModelController::class, 'bulkUpdate'])
            ->name('eModels.bulkUpdate');
        Route::post('eModels/data-calcul', [EModelController::class, 'dataCalcul'])
            ->name('eModels.dataCalcul');
        Route::post('eModels/update-attributes', [EModelController::class, 'updateAttributes'])
            ->name('eModels.updateAttributes');

        Route::resource('eModels', EModelController::class)
            ->parameters(['eModels' => 'eModel']);

        Route::prefix('data')->group(function () {
            Route::post('eModels/import', [EModelController::class, 'import'])
                ->name('eModels.import');
            Route::get('eModels/export/{format}', [EModelController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('eModels.export');
        });
    });
});
