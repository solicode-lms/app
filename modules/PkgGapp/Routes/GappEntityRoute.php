<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\GappEntityController;

// Routes de gestion de l'entité GappEntity (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('gappEntities/{id}/field/{field}/meta', [GappEntityController::class, 'fieldMeta'])
            ->name('gappEntities.field.meta');
        Route::patch('gappEntities/{id}/inline', [GappEntityController::class, 'patchInline'])
            ->name('gappEntities.patchInline');

        Route::get('gappEntities/getData', [GappEntityController::class, 'getData'])
            ->name('gappEntities.getData');

        Route::post('gappEntities/bulk-delete', [GappEntityController::class, 'bulkDelete'])
            ->name('gappEntities.bulkDelete');
        Route::post('gappEntities/bulk-update', [GappEntityController::class, 'bulkUpdate'])
            ->name('gappEntities.bulkUpdate');
        Route::post('gappEntities/data-calcul', [GappEntityController::class, 'dataCalcul'])
            ->name('gappEntities.dataCalcul');
        Route::post('gappEntities/update-attributes', [GappEntityController::class, 'updateAttributes'])
            ->name('gappEntities.updateAttributes');

        Route::resource('gappEntities', GappEntityController::class)
            ->parameters(['gappEntities' => 'gappEntity']);

        Route::prefix('data')->group(function () {
            Route::post('gappEntities/import', [GappEntityController::class, 'import'])
                ->name('gappEntities.import');
            Route::get('gappEntities/export/{format}', [GappEntityController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('gappEntities.export');
        });
    });
});
