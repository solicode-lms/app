<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgApprenants\Controllers\NiveauxScolaireController;

// Routes de gestion de l'entité NiveauxScolaire (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgApprenants')->group(function () {
        Route::get('niveauxScolaires/{id}/field/{field}/meta', [NiveauxScolaireController::class, 'fieldMeta'])
            ->name('niveauxScolaires.field.meta');
        Route::patch('niveauxScolaires/{id}/inline', [NiveauxScolaireController::class, 'patchInline'])
            ->name('niveauxScolaires.patchInline');

        Route::get('niveauxScolaires/getData', [NiveauxScolaireController::class, 'getData'])
            ->name('niveauxScolaires.getData');

        Route::post('niveauxScolaires/bulk-delete', [NiveauxScolaireController::class, 'bulkDelete'])
            ->name('niveauxScolaires.bulkDelete');
        Route::post('niveauxScolaires/bulk-update', [NiveauxScolaireController::class, 'bulkUpdate'])
            ->name('niveauxScolaires.bulkUpdate');
        Route::post('niveauxScolaires/data-calcul', [NiveauxScolaireController::class, 'dataCalcul'])
            ->name('niveauxScolaires.dataCalcul');
        Route::post('niveauxScolaires/update-attributes', [NiveauxScolaireController::class, 'updateAttributes'])
            ->name('niveauxScolaires.updateAttributes');

        Route::resource('niveauxScolaires', NiveauxScolaireController::class)
            ->parameters(['niveauxScolaires' => 'niveauxScolaire']);

        Route::prefix('data')->group(function () {
            Route::post('niveauxScolaires/import', [NiveauxScolaireController::class, 'import'])
                ->name('niveauxScolaires.import');
            Route::get('niveauxScolaires/export/{format}', [NiveauxScolaireController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('niveauxScolaires.export');
        });
    });
});
