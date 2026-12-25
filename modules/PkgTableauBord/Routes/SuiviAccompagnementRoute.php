<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgTableauBord\Controllers\SuiviAccompagnementController;

// Routes de gestion de l'entité SuiviAccompagnement (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgTableauBord')->group(function () {
        Route::get('suiviAccompagnements/{id}/field/{field}/meta', [SuiviAccompagnementController::class, 'fieldMeta'])
            ->name('suiviAccompagnements.field.meta');
        Route::patch('suiviAccompagnements/{id}/inline', [SuiviAccompagnementController::class, 'patchInline'])
            ->name('suiviAccompagnements.patchInline');

        Route::get('suiviAccompagnements/getData', [SuiviAccompagnementController::class, 'getData'])
            ->name('suiviAccompagnements.getData');

        Route::post('suiviAccompagnements/bulk-delete', [SuiviAccompagnementController::class, 'bulkDelete'])
            ->name('suiviAccompagnements.bulkDelete');
        Route::post('suiviAccompagnements/bulk-update', [SuiviAccompagnementController::class, 'bulkUpdate'])
            ->name('suiviAccompagnements.bulkUpdate');
        Route::post('suiviAccompagnements/data-calcul', [SuiviAccompagnementController::class, 'dataCalcul'])
            ->name('suiviAccompagnements.dataCalcul');
        Route::post('suiviAccompagnements/update-attributes', [SuiviAccompagnementController::class, 'updateAttributes'])
            ->name('suiviAccompagnements.updateAttributes');

        Route::resource('suiviAccompagnements', SuiviAccompagnementController::class)
            ->parameters(['suiviAccompagnements' => 'suiviAccompagnement']);

        Route::prefix('data')->group(function () {
            Route::post('suiviAccompagnements/import', [SuiviAccompagnementController::class, 'import'])
                ->name('suiviAccompagnements.import');
            Route::get('suiviAccompagnements/export/{format}', [SuiviAccompagnementController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('suiviAccompagnements.export');
        });
    });
});
