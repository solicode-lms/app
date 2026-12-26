<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgApprentissage\Controllers\RealisationUaPrototypeController;

// Routes de gestion de l'entité RealisationUaPrototype (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgApprentissage')->group(function () {
        Route::get('realisationUaPrototypes/{id}/field/{field}/meta', [RealisationUaPrototypeController::class, 'fieldMeta'])
            ->name('realisationUaPrototypes.field.meta');
        Route::patch('realisationUaPrototypes/{id}/inline', [RealisationUaPrototypeController::class, 'patchInline'])
            ->name('realisationUaPrototypes.patchInline');

        Route::get('realisationUaPrototypes/getData', [RealisationUaPrototypeController::class, 'getData'])
            ->name('realisationUaPrototypes.getData');

        Route::post('realisationUaPrototypes/bulk-delete', [RealisationUaPrototypeController::class, 'bulkDelete'])
            ->name('realisationUaPrototypes.bulkDelete');
        Route::post('realisationUaPrototypes/bulk-update', [RealisationUaPrototypeController::class, 'bulkUpdate'])
            ->name('realisationUaPrototypes.bulkUpdate');
        Route::post('realisationUaPrototypes/data-calcul', [RealisationUaPrototypeController::class, 'dataCalcul'])
            ->name('realisationUaPrototypes.dataCalcul');
        Route::post('realisationUaPrototypes/update-attributes', [RealisationUaPrototypeController::class, 'updateAttributes'])
            ->name('realisationUaPrototypes.updateAttributes');

        Route::resource('realisationUaPrototypes', RealisationUaPrototypeController::class)
            ->parameters(['realisationUaPrototypes' => 'realisationUaPrototype']);

        Route::prefix('data')->group(function () {
            Route::post('realisationUaPrototypes/import', [RealisationUaPrototypeController::class, 'import'])
                ->name('realisationUaPrototypes.import');
            Route::get('realisationUaPrototypes/export/{format}', [RealisationUaPrototypeController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('realisationUaPrototypes.export');
        });
    });
});
