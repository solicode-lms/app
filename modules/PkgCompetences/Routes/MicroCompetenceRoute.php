<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgCompetences\Controllers\MicroCompetenceController;

// Routes de gestion de l'entité MicroCompetence (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCompetences')->group(function () {
        Route::get('microCompetences/{id}/field/{field}/meta', [MicroCompetenceController::class, 'fieldMeta'])
            ->name('microCompetences.field.meta');
        Route::patch('microCompetences/{id}/inline', [MicroCompetenceController::class, 'patchInline'])
            ->name('microCompetences.patchInline');

        Route::get('microCompetences/getData', [MicroCompetenceController::class, 'getData'])
            ->name('microCompetences.getData');

        Route::post('microCompetences/bulk-delete', [MicroCompetenceController::class, 'bulkDelete'])
            ->name('microCompetences.bulkDelete');
        Route::post('microCompetences/bulk-update', [MicroCompetenceController::class, 'bulkUpdate'])
            ->name('microCompetences.bulkUpdate');
        Route::post('microCompetences/data-calcul', [MicroCompetenceController::class, 'dataCalcul'])
            ->name('microCompetences.dataCalcul');
        Route::post('microCompetences/update-attributes', [MicroCompetenceController::class, 'updateAttributes'])
            ->name('microCompetences.updateAttributes');

        Route::resource('microCompetences', MicroCompetenceController::class)
            ->parameters(['microCompetences' => 'microCompetence']);

        Route::prefix('data')->group(function () {
            Route::post('microCompetences/import', [MicroCompetenceController::class, 'import'])
                ->name('microCompetences.import');
            Route::get('microCompetences/export/{format}', [MicroCompetenceController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('microCompetences.export');
        });
    });
});
