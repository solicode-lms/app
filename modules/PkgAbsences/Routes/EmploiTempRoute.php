<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



use Illuminate\Support\Facades\Route;
use Modules\PkgAbsences\Controllers\EmploiTempController;

// routes for emploiTemp management
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAbsences')->group(function () {

        // Edition inline
        Route::get('emploiTemps/{id}/field/{field}/meta', [EmploiTempController::class, 'fieldMeta'])
            ->name('emploiTemps.field.meta');
        Route::patch('emploiTemps/{id}/inline', [EmploiTempController::class, 'patchInline'])
            ->name('emploiTemps.patchInline');

        Route::get('emploiTemps/getData', [EmploiTempController::class, 'getData'])->name('emploiTemps.getData');
        // ✅ Route JSON
        Route::get('emploiTemps/json/{id}', [EmploiTempController::class, 'getEmploiTemp'])
            ->name('emploiTemps.getById');
        // bulk - edit and delete
        Route::post('emploiTemps/bulk-delete', [EmploiTempController::class, 'bulkDelete'])
        ->name('emploiTemps.bulkDelete');
        Route::get('emploiTemps/bulk-edit', [EmploiTempController::class, 'bulkEditForm'])
        ->name('emploiTemps.bulkEdit');
        Route::post('emploiTemps/bulk-update', [EmploiTempController::class, 'bulkUpdate'])
        ->name('emploiTemps.bulkUpdate');

        Route::resource('emploiTemps', EmploiTempController::class)
            ->parameters(['emploiTemps' => 'emploiTemp']);
        // Routes supplémentaires avec préfixe
        Route::prefix('data')->group(function () {
            Route::post('emploiTemps/import', [EmploiTempController::class, 'import'])->name('emploiTemps.import');
            Route::get('emploiTemps/export/{format}', [EmploiTempController::class, 'export'])
            ->where('format', 'csv|xlsx')
            ->name('emploiTemps.export');

        });

        Route::post('emploiTemps/data-calcul', [EmploiTempController::class, 'dataCalcul'])->name('emploiTemps.dataCalcul');
        Route::post('emploiTemps/update-attributes', [EmploiTempController::class, 'updateAttributes'])->name('emploiTemps.updateAttributes');

    

    });
});
