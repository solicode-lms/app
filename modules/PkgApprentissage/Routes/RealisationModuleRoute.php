<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgApprentissage\Controllers\RealisationModuleController;

// Routes de gestion de l'entité RealisationModule (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgApprentissage')->group(function () {
        Route::get('realisationModules/{id}/field/{field}/meta', [RealisationModuleController::class, 'fieldMeta'])
            ->name('realisationModules.field.meta');
        Route::patch('realisationModules/{id}/inline', [RealisationModuleController::class, 'patchInline'])
            ->name('realisationModules.patchInline');

        Route::get('realisationModules/exportCanevas', [RealisationModuleController::class, 'exportCanevas'])
            ->name('realisationModules.exportCanevas');
        Route::get('realisationModules/getData', [RealisationModuleController::class, 'getData'])
            ->name('realisationModules.getData');

        Route::post('realisationModules/bulk-delete', [RealisationModuleController::class, 'bulkDelete'])
            ->name('realisationModules.bulkDelete');
        Route::post('realisationModules/bulk-update', [RealisationModuleController::class, 'bulkUpdate'])
            ->name('realisationModules.bulkUpdate');
        Route::post('realisationModules/data-calcul', [RealisationModuleController::class, 'dataCalcul'])
            ->name('realisationModules.dataCalcul');
        Route::post('realisationModules/update-attributes', [RealisationModuleController::class, 'updateAttributes'])
            ->name('realisationModules.updateAttributes');

        Route::resource('realisationModules', RealisationModuleController::class)
            ->parameters(['realisationModules' => 'realisationModule']);

        Route::prefix('data')->group(function () {
            Route::post('realisationModules/import', [RealisationModuleController::class, 'import'])
                ->name('realisationModules.import');
            Route::get('realisationModules/export/{format}', [RealisationModuleController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('realisationModules.export');
        });
    });
});
