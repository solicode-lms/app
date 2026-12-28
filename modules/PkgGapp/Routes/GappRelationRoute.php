<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\GappRelationController;

// Routes de gestion de l'entité GappRelation (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('gappRelations/{id}/field/{field}/meta', [GappRelationController::class, 'fieldMeta'])
            ->name('gappRelations.field.meta');
        Route::patch('gappRelations/{id}/inline', [GappRelationController::class, 'patchInline'])
            ->name('gappRelations.patchInline');

        Route::get('gappRelations/getData', [GappRelationController::class, 'getData'])
            ->name('gappRelations.getData');

        Route::post('gappRelations/bulk-delete', [GappRelationController::class, 'bulkDelete'])
            ->name('gappRelations.bulkDelete');
        Route::post('gappRelations/bulk-update', [GappRelationController::class, 'bulkUpdate'])
            ->name('gappRelations.bulkUpdate');
        Route::post('gappRelations/data-calcul', [GappRelationController::class, 'dataCalcul'])
            ->name('gappRelations.dataCalcul');
        Route::post('gappRelations/update-attributes', [GappRelationController::class, 'updateAttributes'])
            ->name('gappRelations.updateAttributes');

        Route::resource('gappRelations', GappRelationController::class)
            ->parameters(['gappRelations' => 'gappRelation']);

        Route::prefix('data')->group(function () {
            Route::post('gappRelations/import', [GappRelationController::class, 'import'])
                ->name('gappRelations.import');
            Route::get('gappRelations/export/{format}', [GappRelationController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('gappRelations.export');
        });
    });
});
