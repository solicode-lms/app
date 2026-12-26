<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgApprentissage\Controllers\RealisationChapitreController;

// Routes de gestion de l'entité RealisationChapitre (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgApprentissage')->group(function () {
        Route::get('realisationChapitres/{id}/field/{field}/meta', [RealisationChapitreController::class, 'fieldMeta'])
            ->name('realisationChapitres.field.meta');
        Route::patch('realisationChapitres/{id}/inline', [RealisationChapitreController::class, 'patchInline'])
            ->name('realisationChapitres.patchInline');

        Route::get('realisationChapitres/getData', [RealisationChapitreController::class, 'getData'])
            ->name('realisationChapitres.getData');

        Route::post('realisationChapitres/bulk-delete', [RealisationChapitreController::class, 'bulkDelete'])
            ->name('realisationChapitres.bulkDelete');
        Route::post('realisationChapitres/bulk-update', [RealisationChapitreController::class, 'bulkUpdate'])
            ->name('realisationChapitres.bulkUpdate');
        Route::post('realisationChapitres/data-calcul', [RealisationChapitreController::class, 'dataCalcul'])
            ->name('realisationChapitres.dataCalcul');
        Route::post('realisationChapitres/update-attributes', [RealisationChapitreController::class, 'updateAttributes'])
            ->name('realisationChapitres.updateAttributes');

        Route::resource('realisationChapitres', RealisationChapitreController::class)
            ->parameters(['realisationChapitres' => 'realisationChapitre']);

        Route::prefix('data')->group(function () {
            Route::post('realisationChapitres/import', [RealisationChapitreController::class, 'import'])
                ->name('realisationChapitres.import');
            Route::get('realisationChapitres/export/{format}', [RealisationChapitreController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('realisationChapitres.export');
        });
    });
});
