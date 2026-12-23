<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgCreationProjet\Controllers\LivrableController;

// Routes de gestion de l'entité Livrable (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCreationProjet')->group(function () {
        Route::get('livrables/{id}/field/{field}/meta', [LivrableController::class, 'fieldMeta'])
            ->name('livrables.field.meta');
        Route::patch('livrables/{id}/inline', [LivrableController::class, 'patchInline'])
            ->name('livrables.patchInline');

        Route::get('livrables/getData', [LivrableController::class, 'getData'])
            ->name('livrables.getData');

        Route::post('livrables/bulk-delete', [LivrableController::class, 'bulkDelete'])
            ->name('livrables.bulkDelete');
        Route::post('livrables/bulk-update', [LivrableController::class, 'bulkUpdate'])
            ->name('livrables.bulkUpdate');
        Route::post('livrables/data-calcul', [LivrableController::class, 'dataCalcul'])
            ->name('livrables.dataCalcul');
        Route::post('livrables/update-attributes', [LivrableController::class, 'updateAttributes'])
            ->name('livrables.updateAttributes');

        Route::resource('livrables', LivrableController::class)
            ->parameters(['livrables' => 'livrable']);

        Route::prefix('data')->group(function () {
            Route::post('livrables/import', [LivrableController::class, 'import'])
                ->name('livrables.import');
            Route::get('livrables/export/{format}', [LivrableController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('livrables.export');
        });
    });
});
