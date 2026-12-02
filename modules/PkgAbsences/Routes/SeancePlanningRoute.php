<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



use Illuminate\Support\Facades\Route;
use Modules\PkgAbsences\Controllers\SeancePlanningController;

// routes for seancePlanning management
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAbsences')->group(function () {

        // Edition inline
        Route::get('seancePlannings/{id}/field/{field}/meta', [SeancePlanningController::class, 'fieldMeta'])
            ->name('seancePlannings.field.meta');
        Route::patch('seancePlannings/{id}/inline', [SeancePlanningController::class, 'patchInline'])
            ->name('seancePlannings.patchInline');

        Route::get('seancePlannings/getData', [SeancePlanningController::class, 'getData'])->name('seancePlannings.getData');
        // ✅ Route JSON
        Route::get('seancePlannings/json/{id}', [SeancePlanningController::class, 'getSeancePlanning'])
            ->name('seancePlannings.getById');
        // bulk - edit and delete
        Route::post('seancePlannings/bulk-delete', [SeancePlanningController::class, 'bulkDelete'])
        ->name('seancePlannings.bulkDelete');
        Route::get('seancePlannings/bulk-edit', [SeancePlanningController::class, 'bulkEditForm'])
        ->name('seancePlannings.bulkEdit');
        Route::post('seancePlannings/bulk-update', [SeancePlanningController::class, 'bulkUpdate'])
        ->name('seancePlannings.bulkUpdate');

        Route::resource('seancePlannings', SeancePlanningController::class)
            ->parameters(['seancePlannings' => 'seancePlanning']);
        // Routes supplémentaires avec préfixe
        Route::prefix('data')->group(function () {
            Route::post('seancePlannings/import', [SeancePlanningController::class, 'import'])->name('seancePlannings.import');
            Route::get('seancePlannings/export/{format}', [SeancePlanningController::class, 'export'])
            ->where('format', 'csv|xlsx')
            ->name('seancePlannings.export');

        });

        Route::post('seancePlannings/data-calcul', [SeancePlanningController::class, 'dataCalcul'])->name('seancePlannings.dataCalcul');
        Route::post('seancePlannings/update-attributes', [SeancePlanningController::class, 'updateAttributes'])->name('seancePlannings.updateAttributes');

    

    });
});
