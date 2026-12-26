<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgAbsences\Controllers\SeancePlanningController;

// Routes de gestion de l'entité SeancePlanning (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAbsences')->group(function () {
        Route::get('seancePlannings/{id}/field/{field}/meta', [SeancePlanningController::class, 'fieldMeta'])
            ->name('seancePlannings.field.meta');
        Route::patch('seancePlannings/{id}/inline', [SeancePlanningController::class, 'patchInline'])
            ->name('seancePlannings.patchInline');

        Route::get('seancePlannings/getData', [SeancePlanningController::class, 'getData'])
            ->name('seancePlannings.getData');

        Route::post('seancePlannings/bulk-delete', [SeancePlanningController::class, 'bulkDelete'])
            ->name('seancePlannings.bulkDelete');
        Route::post('seancePlannings/bulk-update', [SeancePlanningController::class, 'bulkUpdate'])
            ->name('seancePlannings.bulkUpdate');
        Route::post('seancePlannings/data-calcul', [SeancePlanningController::class, 'dataCalcul'])
            ->name('seancePlannings.dataCalcul');
        Route::post('seancePlannings/update-attributes', [SeancePlanningController::class, 'updateAttributes'])
            ->name('seancePlannings.updateAttributes');

        Route::resource('seancePlannings', SeancePlanningController::class)
            ->parameters(['seancePlannings' => 'seancePlanning']);

        Route::prefix('data')->group(function () {
            Route::post('seancePlannings/import', [SeancePlanningController::class, 'import'])
                ->name('seancePlannings.import');
            Route::get('seancePlannings/export/{format}', [SeancePlanningController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('seancePlannings.export');
        });
    });
});
