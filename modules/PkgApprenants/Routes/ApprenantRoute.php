<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgApprenants\Controllers\ApprenantController;

// Routes de gestion de l'entité Apprenant (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgApprenants')->group(function () {
        Route::get('apprenants/{id}/field/{field}/meta', [ApprenantController::class, 'fieldMeta'])
            ->name('apprenants.field.meta');
        Route::patch('apprenants/{id}/inline', [ApprenantController::class, 'patchInline'])
            ->name('apprenants.patchInline');

        Route::get('apprenants/getData', [ApprenantController::class, 'getData'])
            ->name('apprenants.getData');

        Route::post('apprenants/bulk-delete', [ApprenantController::class, 'bulkDelete'])
            ->name('apprenants.bulkDelete');
        Route::post('apprenants/bulk-update', [ApprenantController::class, 'bulkUpdate'])
            ->name('apprenants.bulkUpdate');
        Route::post('apprenants/data-calcul', [ApprenantController::class, 'dataCalcul'])
            ->name('apprenants.dataCalcul');
        Route::post('apprenants/update-attributes', [ApprenantController::class, 'updateAttributes'])
            ->name('apprenants.updateAttributes');

        Route::resource('apprenants', ApprenantController::class)
            ->parameters(['apprenants' => 'apprenant']);

        Route::prefix('data')->group(function () {
            Route::post('apprenants/import', [ApprenantController::class, 'import'])
                ->name('apprenants.import');
            Route::get('apprenants/export/{format}', [ApprenantController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('apprenants.export');
        });

        Route::get('apprenants/initPassword/{id}', [ApprenantController::class, 'initPassword'])
            ->name('apprenants.initPassword');
    });
});
