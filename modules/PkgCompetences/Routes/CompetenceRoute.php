<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgCompetences\Controllers\CompetenceController;

// Routes de gestion de l'entité Competence (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCompetences')->group(function () {
        Route::get('competences/{id}/field/{field}/meta', [CompetenceController::class, 'fieldMeta'])
            ->name('competences.field.meta');
        Route::patch('competences/{id}/inline', [CompetenceController::class, 'patchInline'])
            ->name('competences.patchInline');

        Route::get('competences/getData', [CompetenceController::class, 'getData'])
            ->name('competences.getData');

        Route::post('competences/bulk-delete', [CompetenceController::class, 'bulkDelete'])
            ->name('competences.bulkDelete');
        Route::post('competences/bulk-update', [CompetenceController::class, 'bulkUpdate'])
            ->name('competences.bulkUpdate');
        Route::post('competences/data-calcul', [CompetenceController::class, 'dataCalcul'])
            ->name('competences.dataCalcul');
        Route::post('competences/update-attributes', [CompetenceController::class, 'updateAttributes'])
            ->name('competences.updateAttributes');

        Route::resource('competences', CompetenceController::class)
            ->parameters(['competences' => 'competence']);

        Route::prefix('data')->group(function () {
            Route::post('competences/import', [CompetenceController::class, 'import'])
                ->name('competences.import');
            Route::get('competences/export/{format}', [CompetenceController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('competences.export');
        });
    });
});
