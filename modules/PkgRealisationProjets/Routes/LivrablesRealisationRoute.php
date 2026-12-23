<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgRealisationProjets\Controllers\LivrablesRealisationController;

// Routes de gestion de l'entité LivrablesRealisation (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgRealisationProjets')->group(function () {
        Route::get('livrablesRealisations/{id}/field/{field}/meta', [LivrablesRealisationController::class, 'fieldMeta'])
            ->name('livrablesRealisations.field.meta');
        Route::patch('livrablesRealisations/{id}/inline', [LivrablesRealisationController::class, 'patchInline'])
            ->name('livrablesRealisations.patchInline');

        Route::get('livrablesRealisations/getData', [LivrablesRealisationController::class, 'getData'])
            ->name('livrablesRealisations.getData');

        Route::post('livrablesRealisations/bulk-delete', [LivrablesRealisationController::class, 'bulkDelete'])
            ->name('livrablesRealisations.bulkDelete');
        Route::post('livrablesRealisations/bulk-update', [LivrablesRealisationController::class, 'bulkUpdate'])
            ->name('livrablesRealisations.bulkUpdate');
        Route::post('livrablesRealisations/data-calcul', [LivrablesRealisationController::class, 'dataCalcul'])
            ->name('livrablesRealisations.dataCalcul');
        Route::post('livrablesRealisations/update-attributes', [LivrablesRealisationController::class, 'updateAttributes'])
            ->name('livrablesRealisations.updateAttributes');

        Route::resource('livrablesRealisations', LivrablesRealisationController::class)
            ->parameters(['livrablesRealisations' => 'livrablesRealisation']);

        Route::prefix('data')->group(function () {
            Route::post('livrablesRealisations/import', [LivrablesRealisationController::class, 'import'])
                ->name('livrablesRealisations.import');
            Route::get('livrablesRealisations/export/{format}', [LivrablesRealisationController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('livrablesRealisations.export');
        });
    });
});
