<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgAbsences\Controllers\EmploiTempController;

// Routes de gestion de l'entité EmploiTemp (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAbsences')->group(function () {
        Route::get('emploiTemps/{id}/field/{field}/meta', [EmploiTempController::class, 'fieldMeta'])
            ->name('emploiTemps.field.meta');
        Route::patch('emploiTemps/{id}/inline', [EmploiTempController::class, 'patchInline'])
            ->name('emploiTemps.patchInline');

        Route::get('emploiTemps/getData', [EmploiTempController::class, 'getData'])
            ->name('emploiTemps.getData');

        Route::post('emploiTemps/bulk-delete', [EmploiTempController::class, 'bulkDelete'])
            ->name('emploiTemps.bulkDelete');
        Route::post('emploiTemps/bulk-update', [EmploiTempController::class, 'bulkUpdate'])
            ->name('emploiTemps.bulkUpdate');
        Route::post('emploiTemps/data-calcul', [EmploiTempController::class, 'dataCalcul'])
            ->name('emploiTemps.dataCalcul');
        Route::post('emploiTemps/update-attributes', [EmploiTempController::class, 'updateAttributes'])
            ->name('emploiTemps.updateAttributes');

        Route::resource('emploiTemps', EmploiTempController::class)
            ->parameters(['emploiTemps' => 'emploiTemp']);

        Route::prefix('data')->group(function () {
            Route::post('emploiTemps/import', [EmploiTempController::class, 'import'])
                ->name('emploiTemps.import');
            Route::get('emploiTemps/export/{format}', [EmploiTempController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('emploiTemps.export');
        });
    });
});
