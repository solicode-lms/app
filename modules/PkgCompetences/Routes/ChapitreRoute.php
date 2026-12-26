<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgCompetences\Controllers\ChapitreController;

// Routes de gestion de l'entité Chapitre (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCompetences')->group(function () {
        Route::get('chapitres/{id}/field/{field}/meta', [ChapitreController::class, 'fieldMeta'])
            ->name('chapitres.field.meta');
        Route::patch('chapitres/{id}/inline', [ChapitreController::class, 'patchInline'])
            ->name('chapitres.patchInline');

        Route::get('chapitres/getData', [ChapitreController::class, 'getData'])
            ->name('chapitres.getData');

        Route::post('chapitres/bulk-delete', [ChapitreController::class, 'bulkDelete'])
            ->name('chapitres.bulkDelete');
        Route::post('chapitres/bulk-update', [ChapitreController::class, 'bulkUpdate'])
            ->name('chapitres.bulkUpdate');
        Route::post('chapitres/data-calcul', [ChapitreController::class, 'dataCalcul'])
            ->name('chapitres.dataCalcul');
        Route::post('chapitres/update-attributes', [ChapitreController::class, 'updateAttributes'])
            ->name('chapitres.updateAttributes');

        Route::resource('chapitres', ChapitreController::class)
            ->parameters(['chapitres' => 'chapitre']);

        Route::prefix('data')->group(function () {
            Route::post('chapitres/import', [ChapitreController::class, 'import'])
                ->name('chapitres.import');
            Route::get('chapitres/export/{format}', [ChapitreController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('chapitres.export');
        });
    });
});
