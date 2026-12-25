<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgRealisationTache\Controllers\TacheAffectationController;

// Routes de gestion de l'entité TacheAffectation (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgRealisationTache')->group(function () {
        Route::get('tacheAffectations/{id}/field/{field}/meta', [TacheAffectationController::class, 'fieldMeta'])
            ->name('tacheAffectations.field.meta');
        Route::patch('tacheAffectations/{id}/inline', [TacheAffectationController::class, 'patchInline'])
            ->name('tacheAffectations.patchInline');

        Route::get('tacheAffectations/getData', [TacheAffectationController::class, 'getData'])
            ->name('tacheAffectations.getData');

        Route::post('tacheAffectations/bulk-delete', [TacheAffectationController::class, 'bulkDelete'])
            ->name('tacheAffectations.bulkDelete');
        Route::post('tacheAffectations/bulk-update', [TacheAffectationController::class, 'bulkUpdate'])
            ->name('tacheAffectations.bulkUpdate');
        Route::post('tacheAffectations/data-calcul', [TacheAffectationController::class, 'dataCalcul'])
            ->name('tacheAffectations.dataCalcul');
        Route::post('tacheAffectations/update-attributes', [TacheAffectationController::class, 'updateAttributes'])
            ->name('tacheAffectations.updateAttributes');

        Route::resource('tacheAffectations', TacheAffectationController::class)
            ->parameters(['tacheAffectations' => 'tacheAffectation']);

        Route::prefix('data')->group(function () {
            Route::post('tacheAffectations/import', [TacheAffectationController::class, 'import'])
                ->name('tacheAffectations.import');
            Route::get('tacheAffectations/export/{format}', [TacheAffectationController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('tacheAffectations.export');
        });
    });
});
