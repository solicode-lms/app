<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgApprentissage\Controllers\RealisationMicroCompetenceController;

// Routes de gestion de l'entité RealisationMicroCompetence (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgApprentissage')->group(function () {
        Route::get('realisationMicroCompetences/{id}/field/{field}/meta', [RealisationMicroCompetenceController::class, 'fieldMeta'])
            ->name('realisationMicroCompetences.field.meta');
        Route::patch('realisationMicroCompetences/{id}/inline', [RealisationMicroCompetenceController::class, 'patchInline'])
            ->name('realisationMicroCompetences.patchInline');

        Route::get('realisationMicroCompetences/getData', [RealisationMicroCompetenceController::class, 'getData'])
            ->name('realisationMicroCompetences.getData');

        Route::post('realisationMicroCompetences/bulk-delete', [RealisationMicroCompetenceController::class, 'bulkDelete'])
            ->name('realisationMicroCompetences.bulkDelete');
        Route::post('realisationMicroCompetences/bulk-update', [RealisationMicroCompetenceController::class, 'bulkUpdate'])
            ->name('realisationMicroCompetences.bulkUpdate');
        Route::post('realisationMicroCompetences/data-calcul', [RealisationMicroCompetenceController::class, 'dataCalcul'])
            ->name('realisationMicroCompetences.dataCalcul');
        Route::post('realisationMicroCompetences/update-attributes', [RealisationMicroCompetenceController::class, 'updateAttributes'])
            ->name('realisationMicroCompetences.updateAttributes');

        Route::resource('realisationMicroCompetences', RealisationMicroCompetenceController::class)
            ->parameters(['realisationMicroCompetences' => 'realisationMicroCompetence']);

        Route::prefix('data')->group(function () {
            Route::post('realisationMicroCompetences/import', [RealisationMicroCompetenceController::class, 'import'])
                ->name('realisationMicroCompetences.import');
            Route::get('realisationMicroCompetences/export/{format}', [RealisationMicroCompetenceController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('realisationMicroCompetences.export');
        });
    });
});
