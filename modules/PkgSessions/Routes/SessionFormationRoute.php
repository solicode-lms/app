<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgSessions\Controllers\SessionFormationController;

// Routes de gestion de l'entité SessionFormation (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgSessions')->group(function () {
        Route::get('sessionFormations/{id}/field/{field}/meta', [SessionFormationController::class, 'fieldMeta'])
            ->name('sessionFormations.field.meta');
        Route::patch('sessionFormations/{id}/inline', [SessionFormationController::class, 'patchInline'])
            ->name('sessionFormations.patchInline');

        Route::get('sessionFormations/getData', [SessionFormationController::class, 'getData'])
            ->name('sessionFormations.getData');

        Route::post('sessionFormations/bulk-delete', [SessionFormationController::class, 'bulkDelete'])
            ->name('sessionFormations.bulkDelete');
        Route::post('sessionFormations/bulk-update', [SessionFormationController::class, 'bulkUpdate'])
            ->name('sessionFormations.bulkUpdate');
        Route::post('sessionFormations/data-calcul', [SessionFormationController::class, 'dataCalcul'])
            ->name('sessionFormations.dataCalcul');
        Route::post('sessionFormations/update-attributes', [SessionFormationController::class, 'updateAttributes'])
            ->name('sessionFormations.updateAttributes');

        Route::resource('sessionFormations', SessionFormationController::class)
            ->parameters(['sessionFormations' => 'sessionFormation']);

        Route::prefix('data')->group(function () {
            Route::post('sessionFormations/import', [SessionFormationController::class, 'import'])
                ->name('sessionFormations.import');
            Route::get('sessionFormations/export/{format}', [SessionFormationController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('sessionFormations.export');
        });

        Route::get('sessionFormations/add_projet/{id}', [SessionFormationController::class, 'add_projet'])
            ->name('sessionFormations.add_projet');
    });
});
