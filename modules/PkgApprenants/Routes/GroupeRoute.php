<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgApprenants\Controllers\GroupeController;

// Routes de gestion de l'entité Groupe (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgApprenants')->group(function () {
        Route::get('groupes/{id}/field/{field}/meta', [GroupeController::class, 'fieldMeta'])
            ->name('groupes.field.meta');
        Route::patch('groupes/{id}/inline', [GroupeController::class, 'patchInline'])
            ->name('groupes.patchInline');

        Route::get('groupes/getData', [GroupeController::class, 'getData'])
            ->name('groupes.getData');

        Route::post('groupes/bulk-delete', [GroupeController::class, 'bulkDelete'])
            ->name('groupes.bulkDelete');
        Route::post('groupes/bulk-update', [GroupeController::class, 'bulkUpdate'])
            ->name('groupes.bulkUpdate');
        Route::post('groupes/data-calcul', [GroupeController::class, 'dataCalcul'])
            ->name('groupes.dataCalcul');
        Route::post('groupes/update-attributes', [GroupeController::class, 'updateAttributes'])
            ->name('groupes.updateAttributes');

        Route::resource('groupes', GroupeController::class)
            ->parameters(['groupes' => 'groupe']);

        Route::prefix('data')->group(function () {
            Route::post('groupes/import', [GroupeController::class, 'import'])
                ->name('groupes.import');
            Route::get('groupes/export/{format}', [GroupeController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('groupes.export');
        });
    });
});
