<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgFormation\Controllers\FiliereController;

// Routes de gestion de l'entité Filiere (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgFormation')->group(function () {
        Route::get('filieres/{id}/field/{field}/meta', [FiliereController::class, 'fieldMeta'])
            ->name('filieres.field.meta');
        Route::patch('filieres/{id}/inline', [FiliereController::class, 'patchInline'])
            ->name('filieres.patchInline');

        Route::get('filieres/getData', [FiliereController::class, 'getData'])
            ->name('filieres.getData');

        Route::post('filieres/bulk-delete', [FiliereController::class, 'bulkDelete'])
            ->name('filieres.bulkDelete');
        Route::post('filieres/bulk-update', [FiliereController::class, 'bulkUpdate'])
            ->name('filieres.bulkUpdate');
        Route::post('filieres/data-calcul', [FiliereController::class, 'dataCalcul'])
            ->name('filieres.dataCalcul');
        Route::post('filieres/update-attributes', [FiliereController::class, 'updateAttributes'])
            ->name('filieres.updateAttributes');

        Route::resource('filieres', FiliereController::class)
            ->parameters(['filieres' => 'filiere']);

        Route::prefix('data')->group(function () {
            Route::post('filieres/import', [FiliereController::class, 'import'])
                ->name('filieres.import');
            Route::get('filieres/export/{format}', [FiliereController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('filieres.export');
        });
    });
});
