<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgCreationProjet\Controllers\MobilisationUaController;

// Routes de gestion de l'entité MobilisationUa (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCreationProjet')->group(function () {
        Route::get('mobilisationUas/{id}/field/{field}/meta', [MobilisationUaController::class, 'fieldMeta'])
            ->name('mobilisationUas.field.meta');
        Route::patch('mobilisationUas/{id}/inline', [MobilisationUaController::class, 'patchInline'])
            ->name('mobilisationUas.patchInline');

        Route::get('mobilisationUas/getData', [MobilisationUaController::class, 'getData'])
            ->name('mobilisationUas.getData');

        Route::post('mobilisationUas/bulk-delete', [MobilisationUaController::class, 'bulkDelete'])
            ->name('mobilisationUas.bulkDelete');
        Route::post('mobilisationUas/bulk-update', [MobilisationUaController::class, 'bulkUpdate'])
            ->name('mobilisationUas.bulkUpdate');
        Route::post('mobilisationUas/data-calcul', [MobilisationUaController::class, 'dataCalcul'])
            ->name('mobilisationUas.dataCalcul');
        Route::post('mobilisationUas/update-attributes', [MobilisationUaController::class, 'updateAttributes'])
            ->name('mobilisationUas.updateAttributes');

        Route::resource('mobilisationUas', MobilisationUaController::class)
            ->parameters(['mobilisationUas' => 'mobilisationUa']);

        Route::prefix('data')->group(function () {
            Route::post('mobilisationUas/import', [MobilisationUaController::class, 'import'])
                ->name('mobilisationUas.import');
            Route::get('mobilisationUas/export/{format}', [MobilisationUaController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('mobilisationUas.export');
        });
    });
});
