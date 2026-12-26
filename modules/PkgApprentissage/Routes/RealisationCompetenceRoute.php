<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgApprentissage\Controllers\RealisationCompetenceController;

// Routes de gestion de l'entité RealisationCompetence (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgApprentissage')->group(function () {
        Route::get('realisationCompetences/{id}/field/{field}/meta', [RealisationCompetenceController::class, 'fieldMeta'])
            ->name('realisationCompetences.field.meta');
        Route::patch('realisationCompetences/{id}/inline', [RealisationCompetenceController::class, 'patchInline'])
            ->name('realisationCompetences.patchInline');

        Route::get('realisationCompetences/getData', [RealisationCompetenceController::class, 'getData'])
            ->name('realisationCompetences.getData');

        Route::post('realisationCompetences/bulk-delete', [RealisationCompetenceController::class, 'bulkDelete'])
            ->name('realisationCompetences.bulkDelete');
        Route::post('realisationCompetences/bulk-update', [RealisationCompetenceController::class, 'bulkUpdate'])
            ->name('realisationCompetences.bulkUpdate');
        Route::post('realisationCompetences/data-calcul', [RealisationCompetenceController::class, 'dataCalcul'])
            ->name('realisationCompetences.dataCalcul');
        Route::post('realisationCompetences/update-attributes', [RealisationCompetenceController::class, 'updateAttributes'])
            ->name('realisationCompetences.updateAttributes');

        Route::resource('realisationCompetences', RealisationCompetenceController::class)
            ->parameters(['realisationCompetences' => 'realisationCompetence']);

        Route::prefix('data')->group(function () {
            Route::post('realisationCompetences/import', [RealisationCompetenceController::class, 'import'])
                ->name('realisationCompetences.import');
            Route::get('realisationCompetences/export/{format}', [RealisationCompetenceController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('realisationCompetences.export');
        });
    });
});
