<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgCreationProjet\Controllers\ProjetController;

// Routes de gestion de l'entité Projet (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCreationProjet')->group(function () {
        Route::get('projets/{id}/field/{field}/meta', [ProjetController::class, 'fieldMeta'])
            ->name('projets.field.meta');
        Route::patch('projets/{id}/inline', [ProjetController::class, 'patchInline'])
            ->name('projets.patchInline');

        Route::get('projets/getData', [ProjetController::class, 'getData'])
            ->name('projets.getData');

        Route::post('projets/bulk-delete', [ProjetController::class, 'bulkDelete'])
            ->name('projets.bulkDelete');
        Route::post('projets/bulk-update', [ProjetController::class, 'bulkUpdate'])
            ->name('projets.bulkUpdate');
        Route::post('projets/data-calcul', [ProjetController::class, 'dataCalcul'])
            ->name('projets.dataCalcul');
        Route::post('projets/update-attributes', [ProjetController::class, 'updateAttributes'])
            ->name('projets.updateAttributes');

        Route::resource('projets', ProjetController::class)
            ->parameters(['projets' => 'projet']);

        Route::prefix('data')->group(function () {
            Route::post('projets/import', [ProjetController::class, 'import'])
                ->name('projets.import');
            Route::get('projets/export/{format}', [ProjetController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('projets.export');
        });

        Route::get('projets/clonerProjet/{id}', [ProjetController::class, 'clonerProjet'])
            ->name('projets.clonerProjet');
    });
});
