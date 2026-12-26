<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgApprentissage\Controllers\RealisationUaController;

// Routes de gestion de l'entité RealisationUa (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgApprentissage')->group(function () {
        Route::get('realisationUas/{id}/field/{field}/meta', [RealisationUaController::class, 'fieldMeta'])
            ->name('realisationUas.field.meta');
        Route::patch('realisationUas/{id}/inline', [RealisationUaController::class, 'patchInline'])
            ->name('realisationUas.patchInline');

        Route::get('realisationUas/getData', [RealisationUaController::class, 'getData'])
            ->name('realisationUas.getData');

        Route::post('realisationUas/bulk-delete', [RealisationUaController::class, 'bulkDelete'])
            ->name('realisationUas.bulkDelete');
        Route::post('realisationUas/bulk-update', [RealisationUaController::class, 'bulkUpdate'])
            ->name('realisationUas.bulkUpdate');
        Route::post('realisationUas/data-calcul', [RealisationUaController::class, 'dataCalcul'])
            ->name('realisationUas.dataCalcul');
        Route::post('realisationUas/update-attributes', [RealisationUaController::class, 'updateAttributes'])
            ->name('realisationUas.updateAttributes');

        Route::resource('realisationUas', RealisationUaController::class)
            ->parameters(['realisationUas' => 'realisationUa']);

        Route::prefix('data')->group(function () {
            Route::post('realisationUas/import', [RealisationUaController::class, 'import'])
                ->name('realisationUas.import');
            Route::get('realisationUas/export/{format}', [RealisationUaController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('realisationUas.export');
        });
    });
});
