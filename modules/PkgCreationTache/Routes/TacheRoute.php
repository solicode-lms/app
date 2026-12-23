<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgCreationTache\Controllers\TacheController;

// Routes de gestion de l'entité Tache (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCreationTache')->group(function () {
        Route::get('taches/{id}/field/{field}/meta', [TacheController::class, 'fieldMeta'])
            ->name('taches.field.meta');
        Route::patch('taches/{id}/inline', [TacheController::class, 'patchInline'])
            ->name('taches.patchInline');

        Route::get('taches/getData', [TacheController::class, 'getData'])
            ->name('taches.getData');

        Route::post('taches/bulk-delete', [TacheController::class, 'bulkDelete'])
            ->name('taches.bulkDelete');
        Route::post('taches/bulk-update', [TacheController::class, 'bulkUpdate'])
            ->name('taches.bulkUpdate');
        Route::post('taches/data-calcul', [TacheController::class, 'dataCalcul'])
            ->name('taches.dataCalcul');
        Route::post('taches/update-attributes', [TacheController::class, 'updateAttributes'])
            ->name('taches.updateAttributes');

        Route::resource('taches', TacheController::class)
            ->parameters(['taches' => 'tache']);

        Route::prefix('data')->group(function () {
            Route::post('taches/import', [TacheController::class, 'import'])
                ->name('taches.import');
            Route::get('taches/export/{format}', [TacheController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('taches.export');
        });
    });
});
